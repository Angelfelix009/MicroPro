<?php

namespace App\Livewire;

use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $activeInvoices = Invoice::where('status', '!=', 'void');

        $stats = [
            'customers' => Customer::count(),
            'invoices_count' => (clone $activeInvoices)->count(),
            'receipts_count' => Receipt::count(),
            'total_received' => (float) Payment::sum('amount'),
            'outstanding_balance' => (float) (clone $activeInvoices)->sum('balance_due'),
            'overdue_count' => Invoice::where('status', 'overdue')->count(),
        ];

        return view('livewire.dashboard', [
            'stats' => $stats,
            'recentInvoices' => Invoice::with('customer')->latest('created_at')->take(5)->get(),
            'recentPayments' => Payment::with(['customer', 'invoice', 'receipts'])->latest('created_at')->take(5)->get(),
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}