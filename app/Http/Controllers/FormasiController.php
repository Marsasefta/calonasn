<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class FormasiController extends Controller
{
    public function __invoke(Request $request): View
    {
        $path = storage_path('app/private/formasi.json');
        $catalog = File::exists($path) ? json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR) : null;

        $query = trim($request->string('q')->limit(150, '')->toString());
        $instansi = trim($request->string('instansi')->limit(150, '')->toString());
        $jurusan = trim($request->string('jurusan')->limit(150, '')->toString());
        $lokasi = trim($request->string('lokasi')->limit(150, '')->toString());
        $jenjang = trim($request->string('jenjang')->limit(30, '')->toString());
        $jenisFormasi = trim($request->string('jenis_formasi')->limit(80, '')->toString());
        $sort = $request->string('sort')->toString() ?: 'kuota_desc';

        $allRows = collect($catalog['data'] ?? []);

        $instansiOptions = $allRows->pluck('instansi')->filter()->unique()->sort()->values();
        $jenisOptions = $allRows->pluck('jenis_formasi')->filter()->unique()->sort()->values();
        $jurusanOptions = $allRows->pluck('kualifikasi_pendidikan')->flatten(1)->filter()->unique()->sort()->values();
        $provinsiOptions = [
            'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi',
            'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung',
            'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur',
            'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur',
            'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara',
            'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara',
            'Maluku', 'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Selatan', 'Papua Tengah', 'Papua Pegunungan', 'Papua Barat Daya',
        ];

        $rows = $allRows;

        if ($query !== '') {
            $rows = $rows->filter(fn (array $row) => mb_stripos(implode(' ', [
                $row['jabatan'] ?? '',
                $row['instansi'] ?? '',
                $row['lokasi_penempatan'] ?? '',
                implode(' ', $row['kualifikasi_pendidikan'] ?? []),
            ]), $query) !== false);
        }

        if ($instansi !== '') {
            $rows = $rows->filter(fn (array $row) => ($row['instansi'] ?? '') === $instansi);
        }

        if ($jurusan !== '') {
            $rows = $rows->filter(fn (array $row) => mb_stripos(implode(' ', $row['kualifikasi_pendidikan'] ?? []), $jurusan) !== false);
        }

        if ($lokasi !== '') {
            $rows = $rows->filter(fn (array $row) => mb_stripos((string) ($row['lokasi_penempatan'] ?? ''), $lokasi) !== false);
        }

        if ($jenjang !== '') {
            $rows = $rows->filter(function (array $row) use ($jenjang) {
                $pendidikanText = implode(' ', $row['kualifikasi_pendidikan'] ?? []);
                if ($jenjang === 'SLTA') {
                    return mb_stripos($pendidikanText, 'SLTA') !== false || mb_stripos($pendidikanText, 'SMA') !== false || mb_stripos($pendidikanText, 'SMK') !== false;
                }
                return mb_stripos($pendidikanText, $jenjang) !== false;
            });
        }

        if ($jenisFormasi !== '') {
            $rows = $rows->filter(fn (array $row) => ($row['jenis_formasi'] ?? '') === $jenisFormasi);
        }

        $rows = match ($sort) {
            'kuota_asc' => $rows->sortBy('jumlah_kebutuhan'),
            'jabatan_asc' => $rows->sortBy('jabatan', SORT_NATURAL | SORT_FLAG_CASE),
            'instansi_asc' => $rows->sortBy('instansi', SORT_NATURAL | SORT_FLAG_CASE),
            default => $rows->sortByDesc('jumlah_kebutuhan'),
        };

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $formasiList = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => route('formasi.index')],
        );

        $activeFilters = array_filter([
            'q' => $query,
            'instansi' => $instansi,
            'jurusan' => $jurusan,
            'lokasi' => $lokasi,
            'jenjang' => $jenjang,
            'jenis_formasi' => $jenisFormasi,
            'sort' => $sort !== 'kuota_desc' ? $sort : '',
        ], fn ($v) => $v !== '');

        if (!empty($activeFilters)) {
            $formasiList->appends($activeFilters);
        }

        return view(auth()->check() ? 'user.formasi' : 'formasi', compact(
            'catalog',
            'formasiList',
            'query',
            'instansi',
            'jurusan',
            'lokasi',
            'jenjang',
            'jenisFormasi',
            'sort',
            'instansiOptions',
            'jenisOptions',
            'jurusanOptions',
            'provinsiOptions',
            'activeFilters'
        ));
    }
}
