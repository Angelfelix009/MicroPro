<?php

namespace App\Livewire\Invoices;

use App\Models\BusinessProfile;
use App\Models\CatalogItem;
use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CreateInvoice extends Component
{
public ?int $customer_id = null;
public string $issue_date;
public string $due_date;
public string $status = 'sent';
public string $discount_type = 'fixed';
public float $discount_value = 0;
public float $tax_rate = 0;
public string $notes = '';
public string $payment_terms = '';

public array $items = [];

    public function mount(?int $customer = null): void
    {
        $business = BusinessProfile::with('documentSetting')->firstOrFail();

        $this->customer_id = $customer;
        $this->issue_date = now()->format('Y-m-d');
        $this->due_date = now()->addDays(14)->format('Y-m-d');
        $this->tax_rate = (float) ($business->documentSetting->default_tax_rate ?? 0);
        $this->payment_terms = $business->default_payment_terms ?? '';

        $this->addItem();
    }

    public function addItem(): void
    {
        $this->items[] = [
            'catalog_item_id' => null,
            'description' => '',
            'quantity' => 1,
            'unit_price' => 0,
            'line_total' => 0,
        ];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function selectCatalogItem(int $index, $catalogItemId): void
    {
        if (! $catalogItemId) {
            return;
        }

        $catalog = CatalogItem::find($catalogItemId);
        if ($catalog) {
            $this->items[$index]['catalog_item_id'] = $catalog->id;
            $this->items[$index]['description'] = $catalog->name . ($catalog->description ? ' - ' . $catalog->description : '');
            $this->items[$index]['unit_price'] = (float) $catalog->unit_price;
            $this->recalculateLine($index);
        }
    }

    public function updatedItems($value, string $key): void
    {
        $index = (int) explode('.', $key)[0];
        $this->recalculateLine($index);
    }

    private function recalculateLine(int $index): void
    {
        $qty = (float) ($this->items[$index]['quantity'] ?? 0);
        $price = (float) ($this->items[$index]['unit_price'] ?? 0);
        $this->items[$index]['line_total'] = round($qty * $price, 2);
    }

    public function getTotalsProperty(): array
    {
        $subtotal = collect($this->items)->sum(fn ($item) => (float) $item['quantity'] * (float) $item['unit_price']);

        $discountAmount = $this->discount_type === 'percentage'
            ? round($subtotal * ($this->discount_value / 100), 2)
            : min((float) $this->discount_value, $subtotal);

        $taxableBase = max($subtotal - $discountAmount, 0);
        $taxAmount = round($taxableBase * ($this->tax_rate / 100), 2);
        $total = round($taxableBase + $taxAmount, 2);

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total' => $total,
        ];
    }

    public function save()
    {
        $this->authorize('invoices.create');

        $this->validate([
            'customer_id' => 'required|exists:customers,id',
            'issue_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:issue_date',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:500',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $totals = $this->totals;

        $invoice = DB::transaction(function () use ($totals) {
            $business = BusinessProfile::firstOrFail();
            $settings = $business->documentSetting()->lockForUpdate()->firstOrFail();

            $invoiceNumber = $settings->invoice_prefix . str_pad((string) $settings->next_invoice_number, 4, '0', STR_PAD_LEFT);
            $settings->increment('next_invoice_number');

            $invoice = Invoice::create([
                'business_profile_id' => $business->id,
                'customer_id' => $this->customer_id,
                'created_by' => Auth::id(),
                'invoice_number' => $invoiceNumber,
                'issue_date' => $this->issue_date,
                'due_date' => $this->due_date ?: null,
                'status' => $this->status,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $this->discount_type,
                'discount_value' => $this->discount_value,
                'discount_amount' => $totals['discount_amount'],
                'tax_rate' => $this->tax_rate,
                'tax_amount' => $totals['tax_amount'],
                'total_amount' => $totals['total'],
                'amount_paid' => 0,
                'balance_due' => $totals['total'],
                'notes' => $this->notes,
                'payment_terms' => $this->payment_terms,
            ]);

            foreach ($this->items as $item) {
                $invoice->items()->create([
                    'catalog_item_id' => $item['catalog_item_id'],
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => round($item['quantity'] * $item['unit_price'], 2),
                ]);
            }

            return $invoice;
        });

        session()->flash('success', "Invoice {$invoice->invoice_number} created successfully.");
        return redirect()->route('invoices.pdf.stream', $invoice);
    }

    public function render()
    {
        return view('livewire.invoices.create-invoice', [
            'customers' => Customer::orderBy('name')->get(),
            'catalogItems' => CatalogItem::orderBy('name')->get(),
            'business' => BusinessProfile::first(),
            'totals' => $this->totals,
        ])->layout('layouts.app');
    }
}