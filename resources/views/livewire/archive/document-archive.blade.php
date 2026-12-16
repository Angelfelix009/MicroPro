<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    @php $sym = $business->currency_symbol; @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Document Archive & Global Search</h1>
            <p class="text-sm text-gray-500">Retrieve any historical invoice, receipt, or item description.</p>
        </div>

        <div class="inline-flex rounded-lg border border-gray-300 bg-white p-1">
            <button wire:click="$set('docType', 'invoices')"
                    class="px-4 py-1.5 text-sm font-medium rounded-md {{ $docType === 'invoices' ? 'bg-blue-700 text-white' : 'text-gray-700' }}">
                Invoices
            </button>
            <button wire:click="$set('docType', 'receipts')"
                    class="px-4 py-1.5 text-sm font-medium rounded-md {{ $docType === 'receipts' ? 'bg-blue-700 text-white' : 'text-gray-700' }}">
                Receipts
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 text-green-800 border border-green-200 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-lg bg-red-50 text-red-800 border border-red-200 text-sm">{{ session('error') }}</div>
@endif

<!-- Filter Bar -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-1 md:grid-cols-5 gap-3">
        <div class="md:col-span-2">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Doc #, customer name, phone, item description, ref..."
                   class="w-full rounded-lg border-gray-300 text-sm">
        </div>

        @if($docType === 'invoices')
            <div>
                <select wire:model.live="status" class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">All Statuses</option>
                    <option value="sent">Unpaid (Sent)</option>
                    <option value="partially_paid">Partially Paid</option>
                    <option value="paid">Paid</option>
                    <option value="overdue">Overdue</option>
                    <option value="draft">Draft</option>
                    <option value="void">Void</option>
                </select>
            </div>
        @endif

        <div>
            <select wire:model.live="groupId" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">All Groups</option>
                @foreach($groups as $grp)
                    <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2">
            <input type="date" wire:model.live="dateFrom" class="w-1/2 rounded-lg border-gray-300 text-xs" title="From Date">
            <input type="date" wire:model.live="dateTo" class="w-1/2 rounded-lg border-gray-300 text-xs" title="To Date">
        </div>
    </div>

    <!-- Results Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        @if($docType === 'invoices')
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Invoice #</th>
                    <th class="px-6 py-3 text-left">Customer</th>
                    <th class="px-6 py-3 text-left">Date</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-right">Total</th>
                    <th class="px-6 py-3 text-right">Balance</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($records as $inv)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-semibold text-gray-900">{{ $inv->invoice_number }}</td>
                        <td class="px-6 py-3">
                            <a href="{{ route('customers.show', $inv->customer) }}" class="text-blue-700 hover:underline">{{ $inv->customer->name }}</a>
                        </td>
                        <td class="px-6 py-3 text-gray-600">{{ $inv->issue_date->format('d M Y') }}</td>
                        <td class="px-6 py-3 uppercase text-xs font-semibold">{{ str_replace('_', ' ', $inv->status) }}</td>
                        <td class="px-6 py-3 text-right">{{ $sym }}{{ number_format($inv->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-right font-semibold">{{ $sym }}{{ number_format($inv->balance_due, 2) }}</td>
                        <td class="px-6 py-3 text-right space-x-2 text-xs font-medium">
                            <a href="{{ route('invoices.pdf.stream', $inv) }}" target="_blank" class="text-blue-700 hover:underline">PDF</a>
                            @if(in_array($inv->status, ['sent', 'partially_paid', 'overdue']))
                                <a href="{{ route('payments.record', ['customer' => $inv->customer_id, 'invoice' => $inv->id]) }}" class="text-emerald-700 hover:underline">Pay</a>
                            @endif
                            @can('invoices.void')
                                @if($inv->status !== 'void' && (float)$inv->amount_paid === 0.0)
                                    <button wire:click="voidInvoice({{ $inv->id }})" wire:confirm="Void invoice {{ $inv->invoice_number }}?" class="text-red-600 hover:underline">Void</button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-8 text-center text-gray-500">No invoices match your search criteria.</td></tr>
                @endforelse
                </tbody>
            </table>
        @else
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Receipt #</th>
                    <th class="px-6 py-3 text-left">Customer</th>
                    <th class="px-6 py-3 text-left">Date</th>
                    <th class="px-6 py-3 text-left">Linked Invoice</th>
                    <th class="px-6 py-3 text-right">Amount</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($records as $rcp)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-semibold text-gray-900">{{ $rcp->receipt_number }}</td>
                        <td class="px-6 py-3">
                            <a href="{{ route('customers.show', $rcp->customer) }}" class="text-blue-700 hover:underline">{{ $rcp->customer->name }}</a>
                        </td>
                        <td class="px-6 py-3 text-gray-600">{{ $rcp->issue_date->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-xs text-gray-600">
                            {{ $rcp->payments->first()?->invoice?->invoice_number ?? 'Standalone' }}
                        </td>
                        <td class="px-6 py-3 text-right font-semibold text-emerald-700">{{ $sym }}{{ number_format($rcp->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-right text-xs font-medium">
                            <a href="{{ route('receipts.pdf.stream', $rcp) }}" target="_blank" class="text-blue-700 hover:underline">Reprint PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500">No receipts match your search criteria.</td></tr>
                @endforelse
                </tbody>
            </table>
        @endif

        <div class="p-4 border-t border-gray-200">
            {{ $records->links() }}
        </div>
    </div>
</div>