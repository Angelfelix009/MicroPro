<?php

namespace App\Livewire\Archive;

use App\Models\BusinessProfile;
use App\Models\CustomerGroup;
use App\Models\Invoice;
use App\Models\Receipt;
use Livewire\Component;
use Livewire\WithPagination;

class DocumentArchive extends Component
{
    use WithPagination;

public string $docType = 'invoices'; // invoices | receipts
public string $search = '';
public string $status = '';
public string $groupId = '';
public string $dateFrom = '';
public string $dateTo = '';

    public function updated($property): void
    {
        if ($property !== 'page') {
            $this->resetPage();
        }
    }

    public function voidInvoice(int $invoiceId): void
    {
        $this->authorize('invoices.void');

        $invoice = Invoice::findOrFail($invoiceId);

        if ((float) $invoice->amount_paid > 0) {
            session()->flash('error', 'Cannot void an invoice that already has recorded payments. Issue a Credit Note instead.');
            return;
        }

        $invoice->update(['status' => 'void', 'balance_due' => 0]);
        session()->flash('success', "Invoice {$invoice->invoice_number} has been voided.");
    }

    public function render()
    {
        $term = '%' . trim($this->search) . '%';

        if ($this->docType === 'invoices') {
            $records = Invoice::with(['customer.groups'])
                ->when($this->search, function ($q) use ($term) {
                    $q->where(function ($sub) use ($term) {
                        $sub->where('invoice_number', 'like', $term)
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term))
                            ->orWhereHas('items', fn ($i) => $i->where('description', 'like', $term));
                    });
                })
                ->when($this->status, fn ($q) => $q->where('status', $this->status))
                ->when($this->groupId, fn ($q) => $q->whereHas('customer.groups', fn ($g) => $g->where('customer_groups.id', $this->groupId)))
                ->when($this->dateFrom, fn ($q) => $q->whereDate('issue_date', '>=', $this->dateFrom))
                ->when($this->dateTo, fn ($q) => $q->whereDate('issue_date', '<=', $this->dateTo))
                ->latest('issue_date')
                ->paginate(15);
        } else {
            $records = Receipt::with(['customer.groups', 'payments.invoice'])
                ->when($this->search, function ($q) use ($term) {
                    $q->where(function ($sub) use ($term) {
                        $sub->where('receipt_number', 'like', $term)
                            ->orWhere('notes', 'like', $term)
                            ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term))
                            ->orWhereHas('payments', fn ($p) => $p->where('transaction_reference', 'like', $term));
                    });
                })
                ->when($this->groupId, fn ($q) => $q->whereHas('customer.groups', fn ($g) => $g->where('customer_groups.id', $this->groupId)))
                ->when($this->dateFrom, fn ($q) => $q->whereDate('issue_date', '>=', $this->dateFrom))
                ->when($this->dateTo, fn ($q) => $q->whereDate('issue_date', '<=', $this->dateTo))
                ->latest('issue_date')
                ->paginate(15);
        }

        return view('livewire.archive.document-archive', [
            'records' => $records,
            'groups' => CustomerGroup::orderBy('name')->get(),
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}