<?php

namespace Database\Seeders;

use App\Models\Tip;
use Illuminate\Database\Seeder;

class CpnsExtraTipSeeder extends Seeder
{
    public function run(): void
    {
        $extra = [
            // +3 TWK
            ['twk-otonomi-daerah-pusat', 'TWK: Urusan Pusat vs Otonomi Daerah', 'TWK', 'Ketatanegaraan', 'CPNS', 'Menengah', 'cheat_sheet', 60,
                '6 urusan mutlak Pemerintah Pusat: Politik luar negeri, Pertahanan, Keamanan, Yustisi, Moneter/fiskal, Agama.',
                'Bedakan kewenangan pusat dan daerah pada soal otonomi daerah dalam 5 detik.',
                ['highlights' => [['label' => '6 Urusan Pusat', 'desc' => 'Polugri, Hankam, Yustisi, Moneter, Agama'], ['label' => 'Urusan Daerah', 'desc' => 'Pendidikan, Kesehatan, PU, Sosial, Pariwisata']]],
                'Jangan tertukar: urusan agama dan moneter tetap di pusat meski daerah punya otonomi luas.',
                ['Manakah yang merupakan urusan pemerintahan absolut milik Pemerintah Pusat?', ['Pendidikan dasar', 'Kesehatan masyarakat', 'Kebijakan moneter dan fiskal', 'Pariwisata daerah'], 'Kebijakan moneter dan fiskal', 'Moneter & fiskal adalah 1 dari 6 urusan absolut Pemerintah Pusat.']],

            ['twk-wawasan-nusantara', 'TWK: Konsep Wawasan Nusantara', 'TWK', 'Pilar Negara', 'CPNS', 'Dasar', 'keyword_highlight', 60,
                'Wawasan Nusantara = cara pandang bangsa Indonesia memandang wilayahnya sebagai satu kesatuan politik, ekonomi, sosial budaya, dan hankam.',
                'Pahami inti konsep kepulauan Nusantara dalam soal studi kasus.',
                ['example_question' => 'Pembangunan tol laut untuk menyamakan harga barang antar-pulau mencerminkan kesatuan?', 'usual_way' => 'Menebak antara politik atau hankam', 'fast_way' => 'Pemerataan harga & distribusi = kesatuan Ekonomi'],
                'Bedakan kesatuan ekonomi (pemerataan/distribusi) dengan kesatuan politik (hukum/pemerintahan).',
                ['Program pemerataan harga BBM satu harga di seluruh Indonesia mencerminkan Wawasan Nusantara di bidang ...', ['Politik', 'Ekonomi', 'Pertahanan', 'Agama'], 'Ekonomi', 'Pemerataan ekonomi & harga antar-wilayah adalah kesatuan ekonomi.']],

            ['twk-ejaan-EYD-V', 'TWK Bahasa: Imbuhan "di-" vs Kata Depan "di"', 'TWK', 'Bahasa Indonesia', 'CPNS', 'Dasar', 'comparison', 45,
                'Jika bisa diubah menjadi kata kerja aktif "me-", tulis serangkai (ditulis). Jika menunjukkan tempat/waktu, tulis terpisah (di kantor).',
                'Hindari kesalahan ejaan paling sering di soal Bahasa Indonesia TWK.',
                ['example_question' => 'Mana yang benar: "di rumah" atau "dirumah", "diubah" atau "di ubah"?', 'usual_way' => 'Mengira-ngira bunyi kalimat', 'fast_way' => '"mengubah" ada → "diubah" (serangkai). "merumah" tidak ada → "di rumah" (pisah)'],
                'Kata "di mana" selalu ditulis terpisah.',
                ['Penulisan yang paling tepat sesuai EYD adalah ...', ['di tulis di papan', 'ditulis dipapan', 'ditulis di papan', 'di tulis dipapan'], 'ditulis di papan', '"ditulis" (imbuhan pasif) serangkai; "di papan" (tempat) terpisah.']],

            // +4 TIU
            ['tiu-analogi-hubungan-kata', 'TIU Verbal: Teknik Jembatan Kalimat Analogi', 'TIU', 'Verbal', 'CPNS', 'Dasar', 'formula', 45,
                'Buat 1 kalimat penghubung yang persis antara Kata 1 dan Kata 2, lalu uji ke semua opsi.',
                'Jawab soal analogi kata tanpa terjebak asosiasi makna yang terbalik.',
                ['formula' => '[Kata 1] adalah ... dari [Kata 2]', 'example_question' => 'DOKTER : STETOSKOP = ...', 'usual_way' => 'Hanya mencari profesi dan benda', 'fast_way' => 'Dokter MENGGUNAKAN stetoskop untuk bekerja → Koki : Wajan'],
                'Perhatikan urutan arah kalimat! Jika kiri profesi dan kanan alat, opsi tidak boleh terbalik.',
                ['PETANI : CANGKUL = ...', ['Kertas : Pena', 'Nelayan : Jaring', 'Buku : Perpustakaan', 'Kayu : Meja'], 'Nelayan : Jaring', 'Petani menggunakan cangkul; nelayan menggunakan jaring.']],

            ['tiu-akar-kuadrat-cepat', 'TIU Numerik: Estimasi Akar Kuadrat Cepat', 'TIU', 'Numerik', 'CPNS', 'Menengah', 'formula', 60,
                'Apit bilangan di antara dua kuadrat puluhan terdekat, lalu cek digit terakhirnya.',
                'Cari √1.296 atau √2.025 tanpa kalkulator dalam 5 detik.',
                ['formula' => '30²=900 | 40²=1600 | 50²=2500', 'example_question' => '√1.296 = ...', 'usual_way' => 'Mencoba perkalian satu per satu', 'fast_way' => 'Antara 30² (900) dan 40² (1600), ekor 6 → 34 atau 36. Dekat 1600 → 36'],
                'Bilangan kuadrat tidak pernah berakhiran 2, 3, 7, atau 8.',
                ['Hasil dari √1.764 adalah ...', ['38', '42', '44', '46', '48'], '42', 'Antara 40² (1600) & 50² (2500), ekor 4 → 42² = 1.764.']],

            ['tiu-himpunan-irisan', 'TIU: Rumus Cepat Diagram Venn 2 Himpunan', 'TIU', 'Numerik', 'CPNS', 'Menengah', 'formula', 60,
                'Total = Suka A + Suka B - Suka Keduanya + Tidak Suka Keduanya.',
                'Selesaikan soal survei dua kelompok tanpa menggambar lingkaran berulang.',
                ['formula' => 'T = A + B - Keduanya + Tidak', 'example_question' => '30 siswa: 18 suka MTK, 15 suka IPA, 5 tidak suka keduanya. Yang suka keduanya?', 'usual_way' => 'Menyusun persamaan (18-x)+x+(15-x)+5=30', 'fast_way' => '(18 + 15 + 5) - 30 = 38 - 30 = 8 siswa'],
                'Pastikan membaca apakah "tidak suka keduanya" ikut dihitung atau 0.',
                ['Dari 40 peserta, 25 lulus TWK, 22 lulus TIU, dan 3 tidak lulus keduanya. Yang lulus keduanya adalah ...', ['8', '10', '12', '15'], '10', '(25 + 22 + 3) - 40 = 50 - 40 = 10 orang.']],

            ['tiu-peluang-sederhana', 'TIU: Peluang Dasar & Komplemen', 'TIU', 'Numerik', 'CPNS', 'Menengah', 'formula', 60,
                'Peluang = Kejadian Diinginkan ÷ Total Ruang Sampel. Jika sulit, hitung 1 - Peluang Kebalikannya.',
                'Hitung soal dadu, koin, dan pengambilan bola dengan cepat.',
                ['formula' => 'P(A) = n(A) / n(S)', 'example_question' => 'Peluang muncul mata dadu genap pada 1 dadu?', 'usual_way' => 'Mendaftar semua kemungkinan', 'fast_way' => 'Genap {2,4,6} = 3 dari 6 → 3/6 = 1/2'],
                'Pada 2 dadu, total ruang sampel adalah 6 × 6 = 36, bukan 12.',
                ['Pada pelemparan 1 buah dadu, peluang munculnya angka lebih dari 4 adalah ...', ['1/6', '1/3', '1/2', '2/3'], '1/3', 'Angka > 4 adalah {5, 6} = 2 dari 6 → 2/6 = 1/3.']],

            // +3 TKP
            ['tkp-berakhlak-mindset', 'TKP: Kacamata ASN BerAKHLAK', 'TKP', 'Strategi', 'CPNS', 'Dasar', 'cheat_sheet', 60,
                'Nilai setiap opsi lewat 7 nilai BerAKHLAK: Berorientasi Pelayanan, Akuntabel, Kompeten, Harmonis, Loyal, Adaptif, Kolaboratif.',
                'Gunakan kompas nilai resmi ASN agar tidak bingung memilih opsi terbaik TKP.',
                ['highlights' => [['label' => 'Pelayanan & Akuntabel', 'desc' => 'Ramah, solutif, jujur, patuh aturan'], ['label' => 'Kompeten & Adaptif', 'desc' => 'Terus belajar & terbuka pada teknologi'], ['label' => 'Harmonis & Kolaboratif', 'desc' => 'Menghargai perbedaan & sinergi tim']]],
                'Hindari opsi yang hanya menguntungkan diri sendiri atau kelompok kecil.',
                ['Saat bingung antara dua opsi TKP yang sama-sama sopan, opsi yang paling layak dipilih adalah ...', ['Yang paling singkat kalimatnya', 'Yang mencerminkan pelayanan publik, akuntabilitas, dan solusi nyata', 'Yang menyerahkan tugas ke orang lain', 'Yang menunda keputusan'], 'Yang mencerminkan pelayanan publik, akuntabilitas, dan solusi nyata', 'Nilai BerAKHLAK mengutamakan pelayanan, integritas, dan solusi.']],

            ['tkp-inisiatif-tanpa-tunggu', 'TKP: Proaktif Tanpa Menunggu Perintah', 'TKP', 'Profesionalisme', 'CPNS', 'Menengah', 'comparison', 60,
                'Ketika melihat pekerjaan terbengkalai atau rekan kewalahan dan Anda punya kapasitas, tawarkan bantuan atau ambil inisiatif sesuai kewenangan.',
                'Naikkan skor pada soal kepekaan dan inisiatif kerja.',
                ['example_question' => 'Pekerjaan Anda sudah selesai lebih awal sementara tim lain masih menumpuk.', 'usual_way' => 'Pulang cepat atau bermain HP karena tugas sendiri beres', 'fast_way' => 'Tawarkan bantuan kepada rekan/tim yang masih sibuk'],
                'Membantu bukan berarti mengambil alih tanggung jawab resmi tanpa koordinasi.',
                ['Tugas Anda hari ini sudah selesai lebih awal, sedangkan rekan satu divisi tampak kewalahan mengejar deadline. Sikap terbaik adalah ...', ['Segera pulang karena tugas Anda selesai', 'Bermain ponsel di meja kerja', 'Menawarkan bantuan sesuai kapasitas agar target divisi tercapai tepat waktu', 'Menunggu hingga diminta atasan'], 'Menawarkan bantuan sesuai kapasitas agar target divisi tercapai tepat waktu', 'Inisiatif membantu tim mencerminkan kolaborasi dan kepedulian kerja.']],

            ['tkp-anti-emosi-ego', 'TKP: Kendalikan Emosi & Ego Pribadi', 'TKP', 'Harmonis', 'CPNS', 'Dasar', 'anti_trap', 60,
                'Coret opsi yang bernada marah, tersinggung, menyalahkan, atau membalas perlakuan tidak menyenangkan.',
                'Amankan poin tinggi pada soal kritik, sindiran, atau tekanan kerja.',
                ['example_question' => 'Ide Anda dikritik tajam oleh rekan di depan rapat.', 'usual_way' => 'Membalas kritik dengan nada tinggi', 'fast_way' => 'Terima masukan dengan tenang, fokus pada perbaikan ide'],
                'Tetap tenang bukan berarti pasrah; sampaikan klarifikasi dengan data secara profesional.',
                ['Saat hasil kerja Anda dikritik keras oleh rekan di hadapan tim, respons terbaik adalah ...', ['Membalas mengkritik pekerjaannya', 'Keluar dari rapat karena tersinggung', 'Mendengarkan dengan tenang, mencatat poin perbaikan, dan berterima kasih atas masukannya', 'Diam dan memusuhinya setelah rapat'], 'Mendengarkan dengan tenang, mencatat poin perbaikan, dan berterima kasih atas masukannya', 'Kedewasaan emosi menjaga keharmonisan dan kualitas kerja.']],

            // +3 Strategi CAT
            ['strategi-cat-urutan-subtes', 'Strategi CAT: Bebas Lompat Urutan Subtes', 'Strategi CAT', 'Navigasi', 'CPNS', 'Dasar', 'decision_tree', 60,
                'Layar CAT BKN membebaskan Anda melompat ke subtes mana pun sejak menit pertama.',
                'Pilih urutan subtes yang paling menjaga fokus otak Anda.',
                ['steps' => ['Opsi 1: TKP dulu saat fokus membaca masih segar → TIU (hitung) → TWK', 'Opsi 2: Kerjakan sesuai urutan yang paling membuat Anda percaya diri']],
                'Jangan membuang waktu bolak-balik subtes tanpa rencana.',
                ['Keunggulan navigasi pada sistem CAT BKN adalah ...', ['Waktu dikunci ketat per subtes', 'Peserta bebas melompat ke nomor atau subtes mana saja selama waktu masih tersedia', 'Jawaban yang sudah dipilih tidak bisa diubah', 'Soal hanya bisa dikerjakan berurutan dari nomor 1'], 'Peserta bebas melompat ke nomor atau subtes mana saja selama waktu masih tersedia', 'Fleksibilitas navigasi memungkinkan strategi pengerjaan yang efisien.']],

            ['strategi-cat-jangan-kosong', 'Strategi CAT: Prinsip Jangan Pernah Kosongkan Jawaban', 'Strategi CAT', 'Penilaian', 'CPNS', 'Dasar', 'anti_trap', 45,
                'Tidak ada pengurangan nilai (sistem minus) pada CAT SKD CPNS. Jawaban salah tetap 0, jawaban benar +5 (TKP 1–5).',
                'Maksimalkan peluang poin di 2 menit terakhir sebelum waktu habis.',
                ['example_question' => 'Sisa waktu 1 menit dan masih ada 5 soal belum terjawab.', 'usual_way' => 'Membiarkannya kosong karena takut salah', 'fast_way' => 'Isi seluruh sisa nomor yang kosong sebelum waktu habis'],
                'Khusus TKP, jangan asal klik jika masih ada waktu karena setiap opsi bernilai 1–5.',
                ['Mengapa peserta disarankan tidak membiarkan satu pun nomor kosong saat waktu CAT hampir habis?', ['Karena soal kosong mendapat nilai minus', 'Karena tidak ada sistem minus, sehingga mengisi sisa soal tetap memberi peluang poin', 'Karena sistem akan membatalkan ujian', 'Karena soal kosong mengurangi skor TWK'], 'Karena tidak ada sistem minus, sehingga mengisi sisa soal tetap memberi peluang poin', 'Tanpa penalti salah, mengisi sisa soal lebih menguntungkan daripada membiarkannya kosong.']],

            ['strategi-cat-fokus-diri-sendiri', 'Strategi CAT: Manajemen Mental di Ruang Ujian', 'Strategi CAT', 'Mental', 'CPNS', 'Dasar', 'cheat_sheet', 45,
                'Jangan panik melihat peserta sebelah sudah selesai lebih dulu — fokus pada tempo dan layar Anda sendiri.',
                'Jaga ketenangan agar tidak ceroboh membaca soal di menit-menit krusial.',
                ['steps' => ['1. Atur napas 5 detik jika merasa panik melihat timer', '2. Fokus pada 1 soal di layar saat ini saja', '3. Biasakan simulasi CAT real-time sebelum hari H']],
                'Panik membuat mata melewatkan kata kunci penting seperti "KECUALI" atau "BUKAN".',
                ['Saat melihat peserta di sebelah sudah selesai lebih awal sementara Anda masih punya 20 soal, sikap terbaik adalah ...', ['Ikut terburu-buru mengklik jawaban tanpa membaca', 'Tetap tenang, fokus pada layar sendiri, dan jaga tempo sesuai sisa waktu', 'Menanyakan jawabannya', 'Langsung klik selesai ujian'], 'Tetap tenang, fokus pada layar sendiri, dan jaga tempo sesuai sisa waktu', 'Setiap peserta punya strategi urutan dan kecepatan berbeda; fokus ke layar sendiri adalah kunci.']],
        ];

        foreach ($extra as $idx => $item) {
            [
                $slug, $title, $category, $subcategory, $examType, $difficulty,
                $contentType, $duration, $keyTakeaway, $previewSummary, $blocks,
                $antiTrap, $challenge
            ] = $item;

            Tip::updateOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    'exam_type' => $examType,
                    'category' => $category,
                    'subcategory' => $subcategory,
                    'tags' => [strtolower($category), strtolower($subcategory)],
                    'difficulty' => $difficulty,
                    'content_type' => $contentType,
                    'key_takeaway' => $keyTakeaway,
                    'preview_summary' => $previewSummary,
                    'content_blocks' => $blocks,
                    'anti_trap' => $antiTrap,
                    'quick_challenge' => [
                        'question' => $challenge[0],
                        'options' => $challenge[1],
                        'correct_option' => $challenge[2],
                        'feedback' => $challenge[3],
                    ],
                    'estimated_duration_seconds' => $duration,
                    'access_level' => 'premium',
                    'status' => 'published',
                    'sort_order' => 61 + $idx,
                    'published_at' => now(),
                ]
            );
        }
    }
}
