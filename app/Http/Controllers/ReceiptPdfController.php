<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;

class ReceiptPdfController extends Controller
{
    public function stream(Receipt $receipt)
    {
        Gate::authorize('receipts.reprint');

        $receipt->load(['businessProfile', 'customer', 'payments.invoice', 'issuer']);

        $pdf = Pdf::loadView('pdf.receipt-microdev', compact('receipt'))
            ->setPaper('a4', 'portrait');

        $safeFilename = str_replace(['/', '\\'], '-', $receipt->receipt_number) . '.pdf';

        return $pdf->stream($safeFilename);
    }

    public function download(Receipt $receipt)
    {
        Gate::authorize('receipts.reprint');

        $receipt->load(['businessProfile', 'customer', 'payments.invoice', 'issuer']);

        $pdf = Pdf::loadView('pdf.receipt-microdev', compact('receipt'))
            ->setPaper('a4', 'portrait');

        $safeFilename = str_replace(['/', '\\'], '-', $receipt->receipt_number) . '.pdf';

        return $pdf->download($safeFilename);
    }
}