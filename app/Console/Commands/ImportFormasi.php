<?php

namespace App\Console\Commands;

use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ImportFormasi extends Command
{
    private const SOURCE = 'https://rekrutmencpns.id/formasi';

    protected $signature = 'formasi:import';

    protected $description = 'Impor katalog formasi publik RekrutmenCPNS.id untuk pencarian lokal';

    public function handle(): int
    {
        try {
            $firstPage = Http::timeout(20)->get(self::SOURCE)->throw()->body();
            if (! preg_match('~<h2><span>([\d.]+)</span> formasi ditemukan</h2>~u', $firstPage, $total)) {
                throw new RuntimeException('Jumlah formasi tidak ditemukan pada halaman sumber.');
            }

            $expected = (int) str_replace('.', '', $total[1]);
            $perPage = count($catalog = $this->parse($firstPage));
            $lastPage = (int) ceil($expected / $perPage);
            $this->info("Mengimpor {$expected} formasi dari {$lastPage} halaman.");

            for ($start = 2; $start <= $lastPage; $start += 6) {
                $pages = range($start, min($start + 5, $lastPage));
                $responses = Http::pool(fn (Pool $pool) => array_map(
                    fn (int $page) => $pool->as((string) $page)->timeout(20)->get(self::SOURCE, ['page' => $page]),
                    $pages,
                ));

                foreach ($pages as $page) {
                    $response = $responses[$page];
                    if (! $response instanceof Response || ! $response->successful()) {
                        throw new RuntimeException("Halaman {$page} gagal diunduh.");
                    }
                    $rows = $this->parse($response->body());
                    if (count($rows) !== min($perPage, $expected - ($page - 1) * $perPage) || array_intersect_key($catalog, $rows)) {
                        throw new RuntimeException("Jumlah atau ID formasi pada halaman {$page} tidak konsisten.");
                    }
                    $catalog += $rows;
                }

                if ($start % 60 === 2 || end($pages) === $lastPage) {
                    $this->line(count($catalog)." / {$expected} formasi terbaca");
                }
                usleep(250_000);
            }

            if (count($catalog) !== $expected) {
                throw new RuntimeException('Jumlah formasi hasil impor tidak cocok dengan katalog sumber.');
            }

            $path = storage_path('app/private/formasi.json');
            File::ensureDirectoryExists(dirname($path));
            File::replace($path, json_encode([
                'source_url' => self::SOURCE,
                'imported_at' => now()->toIso8601String(),
                'data' => array_values($catalog),
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            $this->info("{$expected} formasi tersimpan.");

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }

    private function parse(string $html): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new DOMXPath($document);
        $rows = [];

        foreach ($xpath->query('//article[.//a[@class="btn-detail"]]') as $card) {
            $text = fn (string $query) => trim($xpath->evaluate("string({$query})", $card));
            $detail = $text('.//a[@class="btn-detail"]/@href');
            $jabatan = $text('.//h3');
            $instansi = $text('.//div[@class="c-inst"]/span[last()]');
            $kuota = $text('.//div[@class="kb"]/b');

            if (! preg_match('~^https://rekrutmencpns\.id/formasi/[^/?#]+-([a-f0-9]{12})$~', $detail, $id)
                || $jabatan === '' || $instansi === '' || ! preg_match('/^[\d.]+$/', $kuota) || isset($rows[$id[1]])) {
                throw new RuntimeException('Format kartu formasi sumber berubah atau ID terduplikasi.');
            }

            $education = [];
            foreach ($xpath->query('.//details[@class="pend"]//li', $card) as $program) {
                $education[] = trim($program->textContent);
            }

            $rows[$id[1]] = [
                'source_id' => $id[1],
                'source_url' => $detail,
                'jabatan' => $jabatan,
                'instansi' => $instansi,
                'lokasi_penempatan' => $text('.//div[@class="c-loc"]/span'),
                'jenis_formasi' => $text('.//span[@class="tag jenis"]'),
                'kualifikasi_pendidikan' => $education,
                'jumlah_kebutuhan' => (int) str_replace('.', '', $kuota),
            ];
        }

        if ($rows === []) {
            throw new RuntimeException('Tidak ada kartu formasi yang bisa dibaca.');
        }

        return $rows;
    }
}
