<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;

class InvoicePdfController extends Controller
{
    public function stream(Invoice $invoice)
    {
        Gate::authorize('invoices.view');

        $invoice->load(['businessProfile', 'customer', 'items']);

        $pdf = Pdf::loadView('pdf.invoice-microdev', compact('invoice'))
            ->setPaper('a4', 'portrait');

        $safeFilename = str_replace(['/', '\\'], '-', $invoice->invoice_number) . '.pdf';

        return $pdf->stream($safeFilename);
    }

    public function download(Invoice $invoice)
    {
        Gate::authorize('invoices.view');

        $invoice->load(['businessProfile', 'customer', 'items']);

        $pdf = Pdf::loadView('pdf.invoice-microdev', compact('invoice'))
            ->setPaper('a4', 'portrait');

        $safeFilename = str_replace(['/', '\\'], '-', $invoice->invoice_number) . '.pdf';

        return $pdf->download($safeFilename);
    }
}