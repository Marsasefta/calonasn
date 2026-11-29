<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentProofVerifierService
{
    /**
     * Verifikasi bukti pembayaran menggunakan Gemini Vision API dan aturan anti-duplikat.
     *
     * @return array{
     *     auto_approve: bool,
     *     proof_hash: string,
     *     proof_reference: ?string,
     *     ai_verification_status: string,
     *     ai_notes: string,
     *     extracted: array<string, mixed>
     * }
     */
    public function verify(Transaction $transaction, UploadedFile $file): array
    {
        $realPath = $file->getRealPath();
        $proofHash = $realPath ? hash_file('sha256', $realPath) : hash('sha256', (string) $file->get());

        // 1. Cek duplikat file gambar yang sudah pernah dipakai transaksi sukses lain
        $duplicateByHash = Transaction::where('proof_hash', $proofHash)
            ->where('id', '!=', $transaction->id)
            ->whereIn('status', ['success', 'paid'])
            ->exists();

        if ($duplicateByHash) {
            return [
                'auto_approve' => false,
                'proof_hash' => $proofHash,
                'proof_reference' => null,
                'ai_verification_status' => 'duplicate_detected',
                'ai_notes' => 'Gambar bukti transfer identik dengan transaksi sukses lain. Perlu cek manual admin.',
                'extracted' => [],
            ];
        }

        $apiKey = (string) config('services.gemini.api_key', '');
        $primaryModel = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $fallbackModel = (string) config('services.gemini.fallback_model', 'gemini-3.5-flash-lite');
        $models = array_values(array_unique(array_filter([$primaryModel, $fallbackModel, 'gemini-flash-lite-latest'])));

        if ($apiKey === '') {
            return [
                'auto_approve' => false,
                'proof_hash' => $proofHash,
                'proof_reference' => null,
                'ai_verification_status' => 'api_error',
                'ai_notes' => 'GEMINI_API_KEY belum dikonfigurasi. Dialihkan ke verifikasi manual admin.',
                'extracted' => [],
            ];
        }

        try {
            $imageBytes = file_get_contents($realPath);
            if ($imageBytes === false) {
                throw new \RuntimeException('Gagal membaca file bukti pembayaran.');
            }

            $mimeType = $file->getMimeType() ?: 'image/jpeg';
            $expectedAmount = (int) $transaction->total_amount;

            $prompt = "Analisis gambar bukti pembayaran QRIS/transfer Indonesia berikut untuk invoice {$transaction->invoice_number} dengan tagihan Rp {$expectedAmount}.\n"
                . "Aturan penilaian:\n"
                . "1. is_payment_proof: true hanya jika gambar adalah struk/bukti transaksi pembayaran (e-wallet, m-banking, atau QRIS), bukan foto acak atau layar konfirmasi sebelum bayar.\n"
                . "2. transfer_status: 'success' jika transaksi jelas berhasil/sukses/selesai/dibayar; 'pending' jika masih diproses; 'failed' jika gagal; 'unknown' jika tidak jelas.\n"
                . "3. amount: nominal utama pembayaran ke merchant/penerima dalam Rupiah sebagai integer tanpa titik/koma (contoh: 49123). Jika tidak terbaca, isi 0.\n"
                . "4. recipient_name: nama merchant atau penerima yang tertera di bukti (misal 'CalonASN.id, Digital & Kr' atau 'CALONASN.ID'). Kosongkan jika tidak terbaca.\n"
                . "5. reference_id: nomor referensi / RRN / ID transaksi unik di struk jika ada, kosongkan jika tidak ada.\n"
                . "6. transaction_time: tanggal/jam transaksi di struk jika terbaca, kosongkan jika tidak ada.\n"
                . "7. confidence: 'high' jika teks nominal, status berhasil, dan nama penerima terbaca jelas; selain itu 'medium' atau 'low'.\n"
                . "8. reason: ringkasan singkat hasil pengecekan dalam bahasa Indonesia (maksimal 180 karakter).";

            $payload = [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => base64_encode($imageBytes),
                                ],
                            ],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'is_payment_proof' => ['type' => 'BOOLEAN'],
                            'transfer_status' => [
                                'type' => 'STRING',
                                'enum' => ['success', 'pending', 'failed', 'unknown'],
                            ],
                            'amount' => ['type' => 'INTEGER'],
                            'recipient_name' => ['type' => 'STRING'],
                            'reference_id' => ['type' => 'STRING'],
                            'transaction_time' => ['type' => 'STRING'],
                            'confidence' => [
                                'type' => 'STRING',
                                'enum' => ['high', 'medium', 'low'],
                            ],
                            'reason' => ['type' => 'STRING'],
                        ],
                        'required' => [
                            'is_payment_proof',
                            'transfer_status',
                            'amount',
                            'recipient_name',
                            'reference_id',
                            'confidence',
                            'reason',
                        ],
                    ],
                ],
            ];

            $response = null;
            foreach ($models as $index => $modelName) {
                $response = Http::timeout(20)
                    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}", $payload);

                if ($response->successful()) {
                    break;
                }

                $hasNextModel = $index < (count($models) - 1);
                if ($hasNextModel && in_array($response->status(), [404, 429, 503], true)) {
                    Log::info('Gemini primary model rate-limited, mencoba fallback model', [
                        'transaction_id' => $transaction->id,
                        'failed_model' => $modelName,
                        'status' => $response->status(),
                        'next_model' => $models[$index + 1],
                    ]);
                    continue;
                }

                break;
            }

            if (!$response || !$response->successful()) {
                $statusCode = $response ? $response->status() : 0;
                Log::warning('Gemini payment proof verification HTTP error', [
                    'transaction_id' => $transaction->id,
                    'status' => $statusCode,
                    'body' => $response ? mb_substr($response->body(), 0, 500) : '',
                ]);

                return [
                    'auto_approve' => false,
                    'proof_hash' => $proofHash,
                    'proof_reference' => null,
                    'ai_verification_status' => 'api_error',
                    'ai_notes' => 'Layanan AI sedang sibuk (HTTP ' . $statusCode . '). Dialihkan ke verifikasi manual admin.',
                    'extracted' => [],
                ];
            }

            $rawText = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $data = json_decode($rawText, true);

            if (!is_array($data)) {
                return [
                    'auto_approve' => false,
                    'proof_hash' => $proofHash,
                    'proof_reference' => null,
                    'ai_verification_status' => 'api_error',
                    'ai_notes' => 'Respons AI tidak dapat diparsing. Dialihkan ke verifikasi manual admin.',
                    'extracted' => [],
                ];
            }

            return $this->evaluateExtractedResult($transaction, $proofHash, $data);
        } catch (\Throwable $e) {
            Log::warning('Gemini payment proof verification exception', [
                'transaction_id' => $transaction->id,
                'error' => $e->getMessage(),
            ]);

            return [
                'auto_approve' => false,
                'proof_hash' => $proofHash,
                'proof_reference' => null,
                'ai_verification_status' => 'api_error',
                'ai_notes' => 'Koneksi verifikasi AI bermasalah. Dialihkan ke verifikasi manual admin.',
                'extracted' => [],
            ];
        }
    }

    /**
     * Evaluasi hasil JSON dari AI terhadap aturan kelayakan Auto-ACC.
     *
     * @param array<string, mixed> $data
     * @return array{
     *     auto_approve: bool,
     *     proof_hash: string,
     *     proof_reference: ?string,
     *     ai_verification_status: string,
     *     ai_notes: string,
     *     extracted: array<string, mixed>
     * }
     */
    public function evaluateExtractedResult(Transaction $transaction, string $proofHash, array $data): array
    {
        $isProof = (bool) ($data['is_payment_proof'] ?? false);
        $transferStatus = strtolower(trim((string) ($data['transfer_status'] ?? 'unknown')));
        $detectedAmount = (int) ($data['amount'] ?? 0);
        $recipientName = trim((string) ($data['recipient_name'] ?? ''));
        $referenceId = trim((string) ($data['reference_id'] ?? ''));
        $confidence = strtolower(trim((string) ($data['confidence'] ?? 'low')));
        $reason = trim((string) ($data['reason'] ?? ''));

        $proofReference = $referenceId !== '' ? mb_substr($referenceId, 0, 120) : null;

        // Cek duplikat nomor referensi transaksi jika terbaca
        if ($proofReference !== null) {
            $duplicateByRef = Transaction::where('proof_reference', $proofReference)
                ->where('id', '!=', $transaction->id)
                ->whereIn('status', ['success', 'paid'])
                ->exists();

            if ($duplicateByRef) {
                return [
                    'auto_approve' => false,
                    'proof_hash' => $proofHash,
                    'proof_reference' => $proofReference,
                    'ai_verification_status' => 'duplicate_detected',
                    'ai_notes' => "Nomor referensi ({$proofReference}) sudah pernah dipakai di transaksi lain. Perlu cek manual admin.",
                    'extracted' => $data,
                ];
            }
        }

        $expectedAmount = (int) $transaction->total_amount;
        $normalizedRecipient = preg_replace('/[^a-z0-9]/', '', strtolower($recipientName)) ?? '';
        $recipientMatches = str_contains($normalizedRecipient, 'calonasn');

        $failures = [];
        if (!$isProof) {
            $failures[] = 'gambar bukan bukti transfer';
        }
        if ($transferStatus !== 'success') {
            $failures[] = "status transaksi '{$transferStatus}'";
        }
        if ($detectedAmount !== $expectedAmount) {
            $failures[] = 'nominal terbaca Rp ' . number_format($detectedAmount, 0, ',', '.') . ' != Rp ' . number_format($expectedAmount, 0, ',', '.');
        }
        if (!$recipientMatches) {
            $failures[] = 'nama merchant/penerima tidak cocok (' . ($recipientName !== '' ? $recipientName : 'tidak terbaca') . ')';
        }
        if ($confidence !== 'high') {
            $failures[] = "keyakinan AI '{$confidence}'";
        }

        if (empty($failures)) {
            $note = 'Auto-ACC AI: Nominal Rp ' . number_format($detectedAmount, 0, ',', '.')
                . ' ke ' . $recipientName
                . ($proofReference ? " (Ref: {$proofReference})" : '')
                . ($reason !== '' ? " — {$reason}" : '');

            return [
                'auto_approve' => true,
                'proof_hash' => $proofHash,
                'proof_reference' => $proofReference,
                'ai_verification_status' => 'auto_approved',
                'ai_notes' => $note,
                'extracted' => $data,
            ];
        }

        $note = 'Perlu cek admin: ' . implode('; ', $failures) . ($reason !== '' ? " ({$reason})" : '');

        return [
            'auto_approve' => false,
            'proof_hash' => $proofHash,
            'proof_reference' => $proofReference,
            'ai_verification_status' => 'needs_review',
            'ai_notes' => $note,
            'extracted' => $data,
        ];
    }
}
