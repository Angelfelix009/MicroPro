<?php

namespace App\Livewire\Payments;

use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class RecordPayment extends Component
{
public ?int $customer_id = null;
public ?int $invoice_id = null;
public float $amount = 0;
public string $payment_date;
public string $payment_method = 'bank_transfer';
public string $transaction_reference = '';
public string $notes = '';
public bool $allow_overpayment_to_wallet = false;

    public function mount(?int $customer = null, ?int $invoice = null): void
    {
        $this->payment_date = now()->format('Y-m-d');

        if ($invoice) {
            $inv = Invoice::findOrFail($invoice);
            $this->customer_id = $inv->customer_id;
            $this->invoice_id = $inv->id;
            $this->amount = (float) $inv->balance_due;
        } elseif ($customer) {
            $this->customer_id = $customer;
        }
    }

    public function updatedCustomerId(): void
    {
        $this->invoice_id = null;
        $this->amount = 0;
    }

    public function updatedInvoiceId($value): void
    {
        if ($value) {
            $inv = Invoice::find($value);
            $this->amount = $inv ? (float) $inv->balance_due : 0;
        } else {
            $this->amount = 0;
        }
    }

    public function save()
    {
        $this->authorize('payments.record');

        $this->validate([
            'customer_id' => 'required|exists:customers,id',
            'invoice_id' => 'nullable|exists:invoices,id',
            'amount' => 'required|numeric|min:0.01',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string|max:50',
            'transaction_reference' => 'nullable|string|max:150',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($this->invoice_id) {
            $invoice = Invoice::findOrFail($this->invoice_id);

            if (in_array($invoice->status, ['paid', 'void'])) {
                $this->addError('invoice_id', 'Cannot record payment against a paid or void invoice.');
                return;
            }

            if ($this->amount > (float) $invoice->balance_due && ! $this->allow_overpayment_to_wallet) {
                $this->addError('amount', 'Payment exceeds invoice balance due (' . number_format($invoice->balance_due, 2) . '). Enable wallet credit to accept overpayment.');
                return;
            }
        }

        $receipt = DB::transaction(function () {
            $business = BusinessProfile::firstOrFail();
            $settings = $business->documentSetting()->lockForUpdate()->firstOrFail();
            $customer = Customer::lockForUpdate()->findOrFail($this->customer_id);

            $appliedToInvoice = $this->amount;
            $walletExcess = 0;

            if ($this->invoice_id) {
                $invoice = Invoice::lockForUpdate()->findOrFail($this->invoice_id);
                $balanceDue = (float) $invoice->balance_due;

                if ($this->amount > $balanceDue) {
                    $appliedToInvoice = $balanceDue;
                    $walletExcess = round($this->amount - $balanceDue, 2);
                    $customer->increment('wallet_credit', $walletExcess);
                }

                $newPaid = round((float) $invoice->amount_paid + $appliedToInvoice, 2);
                $newBalance = max(round((float) $invoice->total_amount - $newPaid, 2), 0);

                $invoice->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
                ]);
            }

            // 1. Store single source-of-truth payment transaction
            $payment = Payment::create([
                'business_profile_id' => $business->id,
                'customer_id' => $customer->id,
                'invoice_id' => $this->invoice_id,
                'recorded_by' => Auth::id(),
                'amount' => $this->amount,
                'payment_date' => $this->payment_date,
                'payment_method' => $this->payment_method,
                'transaction_reference' => $this->transaction_reference ?: null,
                'notes' => $walletExcess > 0
                    ? trim($this->notes . " (Includes {$walletExcess} credited to customer wallet)")
                    : ($this->notes ?: null),
            ]);

            // 2. Generate uniquely numbered receipt linked to the payment
            $receiptNumber = $settings->receipt_prefix . str_pad((string) $settings->next_receipt_number, 4, '0', STR_PAD_LEFT);
            $settings->increment('next_receipt_number');

            $receipt = Receipt::create([
                'business_profile_id' => $business->id,
                'customer_id' => $customer->id,
                'issued_by' => Auth::id(),
                'receipt_number' => $receiptNumber,
                'issue_date' => $this->payment_date,
                'total_amount' => $this->amount,
                'notes' => $this->notes ?: null,
            ]);

            $receipt->payments()->attach($payment->id);

            return $receipt;
        });

        session()->flash('success', "Payment recorded and Receipt {$receipt->receipt_number} generated.");
        return redirect()->route('receipts.pdf.stream', $receipt);
    }

    public function render()
    {
        $openInvoices = $this->customer_id
            ? Invoice::where('customer_id', $this->customer_id)
                ->whereIn('status', ['sent', 'partially_paid', 'overdue'])
                ->orderBy('issue_date')
                ->get()
            : collect();

        return view('livewire.payments.record-payment', [
            'customers' => Customer::orderBy('name')->get(),
            'openInvoices' => $openInvoices,
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}