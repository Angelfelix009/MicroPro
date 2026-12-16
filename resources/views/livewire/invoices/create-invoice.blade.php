<div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Create New Invoice</h1>
            <p class="text-sm text-gray-500">Auto-numbered & formatted to {{ $business->name }} standards.</p>
        </div>
    </div>

    <form wire:submit="save" class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 space-y-6">
        <!-- Customer & Dates -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Bill To Customer *</label>
                <select wire:model="customer_id" class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-600 focus:border-blue-600">
                    <option value="">-- Select Customer --</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">
                            {{ $customer->name }} {{ $customer->company_name ? "({$customer->company_name})" : '' }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Issue Date *</label>
                <input type="date" wire:model="issue_date" class="w-full rounded-lg border-gray-300 text-sm">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label>
                <input type="date" wire:model="due_date" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="overflow-x-auto border border-gray-200 rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-blue-700 text-white text-xs uppercase">
                <tr>
                    <th class="px-3 py-3 text-left w-48">Catalog Preset</th>
                    <th class="px-3 py-3 text-left">Description *</th>
                    <th class="px-3 py-3 text-right w-24">Qty *</th>
                    <th class="px-3 py-3 text-right w-36">Unit Price ({{ $business->currency_symbol }})</th>
                    <th class="px-3 py-3 text-right w-36">Total ({{ $business->currency_symbol }})</th>
                    <th class="px-3 py-3 w-12"></th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @foreach($items as $index => $item)
                    <tr>
                        <td class="p-2">
                            <select wire:change="selectCatalogItem({{ $index }}, $event.target.value)" class="w-full rounded border-gray-300 text-xs">
                                <option value="">Custom Item</option>
                                @foreach($catalogItems as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="p-2">
                            <input type="text" wire:model="items.{{ $index }}.description" placeholder="Item or service description" class="w-full rounded border-gray-300 text-sm">
                            @error("items.{$index}.description") <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </td>
                        <td class="p-2">
                            <input type="number" step="0.01" wire:model.live="items.{{ $index }}.quantity" class="w-full rounded border-gray-300 text-sm text-right">
                        </td>
                        <td class="p-2">
                            <input type="number" step="0.01" wire:model.live="items.{{ $index }}.unit_price" class="w-full rounded border-gray-300 text-sm text-right">
                        </td>
                        <td class="p-2 text-right font-semibold text-gray-800">
                            {{ number_format((float)$item['quantity'] * (float)$item['unit_price'], 2) }}
                        </td>
                        <td class="p-2 text-center">
                            @if(count($items) > 1)
                                <button type="button" wire:click="removeItem({{ $index }})" class="text-red-500 hover:text-red-700 font-bold">&times;</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <button type="button" wire:click="addItem" class="text-sm font-medium text-blue-700 hover:text-blue-900">
            + Add Another Line Item
        </button>

        <!-- Notes & Totals Summary -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-gray-200">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Terms / Instructions</label>
                    <textarea wire:model="payment_terms" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Customer Notes</label>
                    <textarea wire:model="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Optional notes shown on invoice..."></textarea>
                </div>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600">Subtotal:</span>
                    <span class="font-semibold">{{ $business->currency_symbol }}{{ number_format($totals['subtotal'], 2) }}</span>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-600">Discount:</span>
                    <div class="flex items-center gap-1">
                        <select wire:model.live="discount_type" class="rounded border-gray-300 text-xs py-1">
                            <option value="fixed">{{ $business->currency_symbol }}</option>
                            <option value="percentage">%</option>
                        </select>
                        <input type="number" step="0.01" wire:model.live="discount_value" class="w-24 rounded border-gray-300 text-xs py-1 text-right">
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <span class="text-gray-600">Tax / VAT (%):</span>
                    <input type="number" step="0.01" wire:model.live="tax_rate" class="w-24 rounded border-gray-300 text-xs py-1 text-right">
                </div>

                <div class="flex justify-between text-gray-600">
                    <span>Tax Amount:</span>
                    <span>{{ $business->currency_symbol }}{{ number_format($totals['tax_amount'], 2) }}</span>
                </div>

                <div class="flex justify-between text-base font-bold text-blue-800 pt-2 border-t border-gray-300">
                    <span>Total Amount:</span>
                    <span>{{ $business->currency_symbol }}{{ number_format($totals['total'], 2) }}</span>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4">
            <button type="submit" wire:click="$set('status', 'draft')" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                Save as Draft
            </button>
            <button type="submit" wire:click="$set('status', 'sent')" class="px-6 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-sm font-medium shadow-sm">
                Save & Generate Invoice PDF
            </button>
        </div>
    </form>
</div>