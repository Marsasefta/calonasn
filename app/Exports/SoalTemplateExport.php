<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SoalTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'kategori',
            'pertanyaan',
            'opsi_a',
            'poin_a',
            'opsi_b',
            'poin_b',
            'opsi_c',
            'poin_c',
            'opsi_d',
            'poin_d',
            'opsi_e',
            'poin_e',
            'pembahasan',
        ];
    }

    public function array(): array
    {
        return [
            [
                'TKP',
                'Saat rekan kerja meminta bantuan padahal Anda sedang dikejar deadline, sikap Anda adalah...',
                'Menolak mentah-mentah karena tugas sendiri lebih penting',
                1,
                'Membantu seadanya tanpa peduli hasilnya',
                2,
                'Menyarankan untuk bertanya kepada rekan lain saja',
                3,
                'Menjelaskan kondisi deadline lalu menawarkan bantuan setelah tugas selesai',
                5,
                'Langsung meninggalkan pekerjaan sendiri untuk membantunya',
                4,
                'Dalam aspek Pelayanan Publik/Jejaring Kerja, komunikasi asertif dan tetap solutif mendapat poin tertinggi (5).',
            ],
            [
                'TWK',
                'Semboyan Bhinneka Tunggal Ika berasal dari kitab Sutasoma karya...',
                'Mpu Tantular',
                5,
                'Mpu Prapanca',
                0,
                'Mpu Sedah',
                0,
                'Mpu Panuluh',
                0,
                'Mpu Gandring',
                0,
                'Kitab Sutasoma ditulis oleh Mpu Tantular pada masa Kerajaan Majapahit.',
            ],
        ];
    }
}
