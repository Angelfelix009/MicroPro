<?php

namespace App\Livewire\Reports;

use App\Exports\FinancialReportExport;
use App\Models\BusinessProfile;
use App\Models\Invoice;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

class FinancialReports extends Component
{
public string $reportType = 'revenue_invoices'; // revenue_invoices | payments_collected | unpaid_balances
public string $dateFrom;
public string $dateTo;

    public function mount(): void
    {
        $this->authorize('reports.view');
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    private function getReportData(): array
    {
        if ($this->reportType === 'payments_collected') {
            $payments = Payment::with(['customer', 'invoice'])
                ->whereDate('payment_date', '>=', $this->dateFrom)
                ->whereDate('payment_date', '<=', $this->dateTo)
                ->orderBy('payment_date')
                ->get();

            return [
                'title' => 'Payments Collected Report',
                'headers' => ['Date', 'Customer', 'Invoice #', 'Method', 'Reference', 'Amount'],
                'rows' => $payments->map(fn ($p) => [
                $p->payment_date->format('Y-m-d'),
                $p->customer->name,
                $p->invoice?->invoice_number ?? 'Standalone',
                    strtoupper($p->payment_method),
                    $p->transaction_reference ?? '-',
                    number_format((float) $p->amount, 2, '.', ''),
                ]),
                'total' => (float) $payments->sum('amount'),
            ];
        }

        $query = Invoice::with('customer')->where('status', '!=', 'void');

        if ($this->reportType === 'unpaid_balances') {
            $query->whereIn('status', ['sent', 'partially_paid', 'overdue']);
            $title = 'Outstanding & Unpaid Balances Report';
        } else {
            $query->whereDate('issue_date', '>=', $this->dateFrom)
                ->whereDate('issue_date', '<=', $this->dateTo);
            $title = 'Invoiced Revenue Report';
        }

        $invoices = $query->orderBy('issue_date')->get();

        return [
            'title' => $title,
            'headers' => ['Issue Date', 'Invoice #', 'Customer', 'Status', 'Total Amount', 'Amount Paid', 'Balance Due'],
            'rows' => $invoices->map(fn ($i) => [
        $i->issue_date->format('Y-m-d'),
        $i->invoice_number,
        $i->customer->name,
        strtoupper(str_replace('_', ' ', $i->status)),
        number_format((float) $i->total_amount, 2, '.', ''),
        number_format((float) $i->amount_paid, 2, '.', ''),
        number_format((float) $i->balance_due, 2, '.', ''),
    ]),
            'total' => (float) ($this->reportType === 'unpaid_balances'
        ? $invoices->sum('balance_due')
        : $invoices->sum('total_amount')),
        ];
    }

    public function exportExcel()
    {
        $this->authorize('reports.export');
        $data = $this->getReportData();
        $filename = str_replace(' ', '_', strtolower($data['title'])) . '_' . now()->format('Ymd') . '.xlsx';

        return Excel::download(new FinancialReportExport($data['rows'], $data['headers']), $filename);
    }

    public function exportPdf()
    {
        $this->authorize('reports.export');
        $data = $this->getReportData();
        $business = BusinessProfile::first();

        $pdf = Pdf::loadView('pdf.financial-report', [
            'data' => $data,
            'business' => $business,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
        ])->setPaper('a4', 'landscape');

        $filename = str_replace(' ', '_', strtolower($data['title'])) . '_' . now()->format('Ymd') . '.pdf';

        return response()->streamDownload(fn () => print($pdf->output()), $filename);
    }

    public function render()
    {
        return view('livewire.reports.financial-reports', [
            'report' => $this->getReportData(),
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}