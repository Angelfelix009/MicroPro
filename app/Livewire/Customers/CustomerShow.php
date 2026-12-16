<?php

namespace App\Livewire\Customers;

use App\Models\BusinessProfile;
use App\Models\Customer;
use Livewire\Component;

class CustomerShow extends Component
{
public Customer $customer;
public string $invoiceStatusFilter = 'all';

    public function mount(Customer $customer): void
    {
        $this->authorize('customers.view');
        $this->customer = $customer->load('groups');
    }

    public function render()
    {
        $invoicesQuery = $this->customer->invoices()->latest('issue_date');

        if ($this->invoiceStatusFilter !== 'all') {
            $invoicesQuery->where('status', $this->invoiceStatusFilter);
        }

        $activeInvoices = $this->customer->invoices()->where('status', '!=', 'void');

        $summary = [
            'total_invoiced' => (float) (clone $activeInvoices)->sum('total_amount'),
            'total_paid' => (float) $this->customer->payments()->sum('amount'),
            'balance_due' => (float) (clone $activeInvoices)->sum('balance_due'),
            'wallet_credit' => (float) $this->customer->wallet_credit,
        ];

        return view('livewire.customers.customer-show', [
            'invoices' => $invoicesQuery->get(),
            'receipts' => $this->customer->receipts()->with('payments.invoice')->latest('issue_date')->get(),
            'summary' => $summary,
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}