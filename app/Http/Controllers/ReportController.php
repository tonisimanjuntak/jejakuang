<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\FinancialReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly FinancialReportService $reportService,
        private readonly BudgetService $budgetService,
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2000, min(2100, (int) $request->input('year', now()->year)));

        $summary = $this->reportService->getMonthlySummary($user, $month, $year);
        $incomeBreakdown = $this->reportService->getCategoryBreakdown($user, $month, $year, Transaction::TYPE_INCOME);
        $expenseBreakdown = $this->reportService->getCategoryBreakdown($user, $month, $year, Transaction::TYPE_EXPENSE);
        $budgetProgress = $this->budgetService->getMonthlyProgress($user, $month, $year);

        $transactions = $user->transactions()
            ->with(['wallet', 'category'])
            ->forPeriod($month, $year)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        return view('reports.index', compact(
            'month',
            'year',
            'summary',
            'incomeBreakdown',
            'expenseBreakdown',
            'budgetProgress',
            'transactions'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $month = max(1, min(12, (int) $request->input('month', now()->month)));
        $year = max(2000, min(2100, (int) $request->input('year', now()->year)));

        $periodLabel = Carbon::createFromDate($year, $month, 1)->format('Y_m');
        $filename = "JejakUang_Laporan_{$periodLabel}.csv";

        $transactions = $user->transactions()
            ->with(['wallet', 'category'])
            ->forPeriod($month, $year)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get();

        $summary = $this->reportService->getMonthlySummary($user, $month, $year);

        return response()->streamDownload(function () use ($transactions, $summary, $month, $year) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean Excel rendering
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Laporan Keuangan Bulanan JejakUang', sprintf('%02d/%d', $month, $year)]);
            fputcsv($handle, ['Total Penerimaan', number_format($summary['totalIncome'], 2, '.', '')]);
            fputcsv($handle, ['Total Pengeluaran', number_format($summary['totalExpense'], 2, '.', '')]);
            fputcsv($handle, ['Selisih Bersih', number_format($summary['netCashflow'], 2, '.', '')]);
            fputcsv($handle, []);
            fputcsv($handle, ['Tanggal', 'Jenis', 'Kategori', 'Dompet', 'Nominal', 'Catatan']);

            foreach ($transactions as $tx) {
                fputcsv($handle, [
                    $tx->transaction_date->toDateString(),
                    $tx->type === Transaction::TYPE_INCOME ? 'Penerimaan' : 'Pengeluaran',
                    $this->escapeCsvCell($tx->category?->name ?? ''),
                    $this->escapeCsvCell($tx->wallet?->name ?? ''),
                    number_format((float) $tx->amount, 2, '.', ''),
                    $this->escapeCsvCell((string) ($tx->note ?? '')),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize spreadsheet formula prefixes in exported text cells.
     */
    private function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
