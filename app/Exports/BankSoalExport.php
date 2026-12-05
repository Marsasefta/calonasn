<?php

namespace App\Exports;

use App\Models\Question;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BankSoalExport implements FromCollection, WithHeadings
{
    public function __construct(protected ?string $categoryName = null)
    {
    }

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

    public function collection(): Collection
    {
        $query = Question::with([
            'category',
            'options' => fn ($q) => $q->orderBy('id'),
        ])->orderBy('id');

        if (!empty($this->categoryName)) {
            $categoryName = strtoupper(trim($this->categoryName));
            $query->whereHas('category', function ($q) use ($categoryName) {
                $q->whereRaw('UPPER(name) = ?', [$categoryName]);
            });
        }

        return $query->get()->map(function (Question $question) {
            $options = $question->options->values();
            $row = [
                $question->category->name ?? '-',
                $question->question_text,
            ];

            for ($i = 0; $i < 5; $i++) {
                $opt = $options->get($i);
                $row[] = $opt ? $opt->option_text : '';
                $row[] = $opt ? (int) $opt->point : 0;
            }

            $row[] = $question->discussion ?? '';

            return $row;
        });
    }
}
