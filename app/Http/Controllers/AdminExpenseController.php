<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminExpenseController extends Controller
{
    public function index(Request $request)
    {
        $monthFilter = trim((string) $request->query('month', ''));
        $categoryFilter = trim((string) $request->query('category', ''));

        $query = Expense::query()->orderByDesc('expense_date')->orderByDesc('id');

        if ($monthFilter !== '' && preg_match('/^\d{4}-\d{2}$/', $monthFilter)) {
            [$year, $month] = explode('-', $monthFilter);
            $query->whereYear('expense_date', (int) $year)
                  ->whereMonth('expense_date', (int) $month);
        } else {
            $monthFilter = '';
        }

        if ($categoryFilter !== '' && array_key_exists($categoryFilter, Expense::CATEGORIES)) {
            $query->where('category', $categoryFilter);
        } else {
            $categoryFilter = '';
        }

        $expenses = $query->get();

        $today = Carbon::today();
        $targetMonth = $monthFilter !== ''
            ? Carbon::createFromFormat('Y-m', $monthFilter)->startOfMonth()
            : $today->copy()->startOfMonth();

        // Pengeluaran & Pendapatan Hari Ini
        $todayTotal = (int) Expense::whereDate('expense_date', $today)->sum('amount');
        $todayRevenue = (int) Transaction::whereRaw('LOWER(status) = ?', ['success'])
            ->whereDate('created_at', $today)
            ->sum('total_amount');
        $todayNetProfit = $todayRevenue - $todayTotal;
        $todaySplit = $this->splitOwnerProfit($todayNetProfit);

        // Pengeluaran & Pendapatan Bulan Terpilih (default bulan berjalan)
        $monthTotal = (int) Expense::whereYear('expense_date', $targetMonth->year)
            ->whereMonth('expense_date', $targetMonth->month)
            ->sum('amount');
        $monthRevenueStats = Transaction::whereRaw('LOWER(status) = ?', ['success'])
            ->whereYear('created_at', $targetMonth->year)
            ->whereMonth('created_at', $targetMonth->month)
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total')
            ->first();
        $monthRevenue = (int) ($monthRevenueStats->total ?? 0);
        $monthRevenueCount = (int) ($monthRevenueStats->tx_count ?? 0);
        $monthNetProfit = $monthRevenue - $monthTotal;
        $monthSplit = $this->splitOwnerProfit($monthNetProfit);

        // Total Semua Waktu
        $adsTotal = (int) Expense::where('category', 'iklan')->sum('amount');
        $allTimeTotal = (int) Expense::sum('amount');
        $allTimeRevenueStats = Transaction::whereRaw('LOWER(status) = ?', ['success'])
            ->selectRaw('COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total')
            ->first();
        $allTimeRevenue = (int) ($allTimeRevenueStats->total ?? 0);
        $allTimeRevenueCount = (int) ($allTimeRevenueStats->tx_count ?? 0);
        $allTimeNetProfit = $allTimeRevenue - $allTimeTotal;
        $allTimeSplit = $this->splitOwnerProfit($allTimeNetProfit);

        // Ringkasan kartu utama: Semua Waktu by default, atau Bulan Terpilih jika difilter
        $isMonthFiltered = $monthFilter !== '';
        $summaryLabel = $isMonthFiltered ? $targetMonth->translatedFormat('F Y') : 'Semua Waktu';
        $summaryRevenue = $isMonthFiltered ? $monthRevenue : $allTimeRevenue;
        $summaryRevenueCount = $isMonthFiltered ? $monthRevenueCount : $allTimeRevenueCount;
        $summaryExpense = $isMonthFiltered ? $monthTotal : $allTimeTotal;
        $summaryNetProfit = $isMonthFiltered ? $monthNetProfit : $allTimeNetProfit;
        $summarySplit = $isMonthFiltered ? $monthSplit : $allTimeSplit;

        $filteredTotal = (int) $expenses->sum('amount');

        // Rekap Akuntansi & Bagi Hasil per Bulan (gabungan omzet + pengeluaran)
        $expenseByMonth = Expense::query()
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as ym, COUNT(*) as total_items, SUM(amount) as total_amount")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $revenueByMonth = Transaction::query()
            ->whereRaw('LOWER(status) = ?', ['success'])
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total_revenue")
            ->groupBy('ym')
            ->get()
            ->keyBy('ym');

        $allMonths = $expenseByMonth->keys()
            ->merge($revenueByMonth->keys())
            ->unique()
            ->sortDesc()
            ->take(12)
            ->values();

        $monthlyRecap = $allMonths->map(function (string $ym) use ($expenseByMonth, $revenueByMonth) {
            $dt = Carbon::createFromFormat('Y-m', $ym);
            $expRow = $expenseByMonth->get($ym);
            $revRow = $revenueByMonth->get($ym);

            $revenue = (int) ($revRow->total_revenue ?? 0);
            $txCount = (int) ($revRow->tx_count ?? 0);
            $expense = (int) ($expRow->total_amount ?? 0);
            $expenseCount = (int) ($expRow->total_items ?? 0);
            $netProfit = $revenue - $expense;
            $split = $this->splitOwnerProfit($netProfit);

            return (object) [
                'ym' => $ym,
                'label' => $dt ? $dt->translatedFormat('F Y') : $ym,
                'tx_count' => $txCount,
                'revenue' => $revenue,
                'total_items' => $expenseCount,
                'total_amount' => $expense,
                'net_profit' => $netProfit,
                'fentha_share' => $split['fentha'],
                'marsa_share' => $split['marsa'],
            ];
        });

        return view('admin.expenses', [
            'expenses' => $expenses,
            'categories' => Expense::CATEGORIES,
            'monthFilter' => $monthFilter,
            'categoryFilter' => $categoryFilter,
            'targetMonthLabel' => $targetMonth->translatedFormat('F Y'),
            'targetMonthYm' => $monthFilter,
            'summaryLabel' => $summaryLabel,
            'summaryRevenue' => $summaryRevenue,
            'summaryRevenueCount' => $summaryRevenueCount,
            'summaryExpense' => $summaryExpense,
            'summaryNetProfit' => $summaryNetProfit,
            'summarySplit' => $summarySplit,
            'todayTotal' => $todayTotal,
            'todayRevenue' => $todayRevenue,
            'todayNetProfit' => $todayNetProfit,
            'todaySplit' => $todaySplit,
            'monthTotal' => $monthTotal,
            'monthRevenue' => $monthRevenue,
            'monthRevenueCount' => $monthRevenueCount,
            'monthNetProfit' => $monthNetProfit,
            'monthSplit' => $monthSplit,
            'adsTotal' => $adsTotal,
            'allTimeTotal' => $allTimeTotal,
            'allTimeRevenue' => $allTimeRevenue,
            'allTimeNetProfit' => $allTimeNetProfit,
            'allTimeSplit' => $allTimeSplit,
            'filteredTotal' => $filteredTotal,
            'monthlyRecap' => $monthlyRecap,
        ]);
    }

    /**
     * Bagi laba bersih 50:50 untuk 2 owner (Fentha & Marsa).
     *
     * @return array{fentha: int, marsa: int}
     */
    private function splitOwnerProfit(int $netProfit): array
    {
        if ($netProfit <= 0) {
            return ['fentha' => 0, 'marsa' => 0];
        }

        $fentha = intdiv($netProfit, 2);
        $marsa = $netProfit - $fentha;

        return ['fentha' => $fentha, 'marsa' => $marsa];
    }

    public function store(Request $request)
    {
        $validated = $this->validateExpense($request);

        Expense::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('admin.expenses.index')
            ->with('success', 'Pengeluaran berhasil dicatat.');
    }

    public function update(Request $request, int $id)
    {
        $expense = Expense::findOrFail($id);
        $validated = $this->validateExpense($request);

        $expense->update($validated);

        return back()->with('success', 'Data pengeluaran berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        $expense = Expense::findOrFail($id);
        $expense->delete();

        return back()->with('success', 'Data pengeluaran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExpense(Request $request): array
    {
        $cleanAmount = preg_replace('/\D+/', '', (string) $request->input('amount', ''));
        $request->merge(['amount' => $cleanAmount === '' ? null : (int) $cleanAmount]);

        return $request->validate([
            'expense_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:' . implode(',', array_keys(Expense::CATEGORIES))],
            'amount' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'name.required' => 'Nama pengeluaran wajib diisi.',
            'category.required' => 'Pilih kategori pengeluaran.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
        ]);
    }
}
