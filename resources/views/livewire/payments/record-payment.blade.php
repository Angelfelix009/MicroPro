<div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Record Payment & Issue Receipt</h1>
        <p class="text-sm text-gray-500">Log full or instalment payments against an invoice, or issue a standalone receipt.</p>
    </div>

    <form wire:submit="save" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Customer -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Customer *</label>
                <select wire:model.live="customer_id" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-600 focus:border-blue-600">
                    <option value="">-- Select Customer --</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">
                            {{ $customer->name }} {{ $customer->company_name ? "({$customer->company_name})" : '' }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <!-- Invoice (Optional for Standalone Receipt) -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Apply to Invoice (Optional)</label>
                <select wire:model.live="invoice_id" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-600 focus:border-blue-600" @disabled(!$customer_id)>
                    <option value="">Standalone Receipt (No Invoice)</option>
                    @foreach($openInvoices as $inv)
                        <option value="{{ $inv->id }}">
                            {{ $inv->invoice_number }} — Balance: {{ $business->currency_symbol }}{{ number_format($inv->balance_due, 2) }}
                        </option>
                    @endforeach
                </select>
                @error('invoice_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Amount Received -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Amount Received ({{ $business->currency_symbol }}) *</label>
                <input type="number" step="0.01" wire:model="amount" class="w-full rounded-lg border-gray-300 text-sm font-semibold">
                @error('amount') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <!-- Payment Date -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Date *</label>
                <input type="date" wire:model="payment_date" class="w-full rounded-lg border-gray-300 text-sm">
                @error('payment_date') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <!-- Payment Method -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method *</label>
                <select wire:model="payment_method" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="cash">Cash</option>
                    <option value="pos">POS Terminal</option>
                    <option value="card">Online Card</option>
                    <option value="wallet_credit">Customer Wallet Credit</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Reference / Bank Narration</label>
            <input type="text" wire:model="transaction_reference" placeholder="e.g. NIP/000013260827..." class="w-full rounded-lg border-gray-300 text-sm">
        </div>

        @if($invoice_id)
            <div class="flex items-center gap-2 bg-blue-50 p-3 rounded-lg border border-blue-100">
                <input type="checkbox" id="overpay" wire:model="allow_overpayment_to_wallet" class="rounded border-gray-300 text-blue-700 focus:ring-blue-600">
                <label for="overpay" class="text-xs text-blue-900">
                    If payment exceeds invoice balance, credit the excess automatically to the customer's wallet balance.
                </label>
            </div>
        @endif

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Receipt Notes</label>
            <textarea wire:model="notes" rows="2" placeholder="Optional description shown on the official receipt..." class="w-full rounded-lg border-gray-300 text-sm"></textarea>
        </div>

        <div class="flex justify-end pt-3 border-t border-gray-200">
            <button type="submit" class="px-6 py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-sm font-medium shadow-sm">
                Save Payment & Generate Official Receipt
            </button>
        </div>
    </form>
</div>