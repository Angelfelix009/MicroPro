<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
@php $sym = $business->currency_symbol; @endphp

<!-- Header & Quick Actions -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold text-gray-900">{{ $customer->name }}</h1>
                @foreach($customer->groups as $group)
                    <span class="px-2.5 py-0.5 text-xs rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                        {{ $group->name }}
                    </span>
                @endforeach
            </div>
            <div class="text-sm text-gray-600 mt-1 space-x-3">
                @if($customer->company_name)<span>{{ $customer->company_name }}</span><span>&bull;</span>@endif
                @if($customer->phone)<span>{{ $customer->phone }}</span><span>&bull;</span>@endif
                @if($customer->email)<span>{{ $customer->email }}</span>@endif
            </div>
            @if($customer->billing_address)
                <p class="text-xs text-gray-500 mt-1">{{ $customer->billing_address }}</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @can('invoices.create')
                <a href="{{ route('invoices.create', ['customer' => $customer->id]) }}"
                   class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm">
                    + New Invoice
                </a>
            @endcan
            @can('payments.record')
                <a href="{{ route('payments.record', ['customer' => $customer->id]) }}"
                   class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm">
                    + Record Payment
                </a>
            @endcan
        </div>
    </div>

    <!-- Financial Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-medium text-gray-500 uppercase">Total Invoiced</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ $sym }}{{ number_format($summary['total_invoiced'], 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-medium text-gray-500 uppercase">Total Payments Received</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $sym }}{{ number_format($summary['total_paid'], 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-medium text-gray-500 uppercase">Outstanding Balance</div>
            <div class="text-2xl font-bold text-red-600 mt-1">{{ $sym }}{{ number_format($summary['balance_due'], 2) }}</div>
        </div>
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-medium text-gray-500 uppercase">Unallocated Wallet Credit</div>
            <div class="text-2xl font-bold text-blue-700 mt-1">{{ $sym }}{{ number_format($summary['wallet_credit'], 2) }}</div>
        </div>
    </div>

    <!-- Invoices History -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-lg font-bold text-gray-900">Invoices ({{ $invoices->count() }})</h2>
            <select wire:model.live="invoiceStatusFilter" class="rounded-lg border-gray-300 text-xs">
                <option value="all">All Statuses</option>
                <option value="sent">Unpaid (Sent)</option>
                <option value="partially_paid">Partially Paid</option>
                <option value="paid">Paid</option>
                <option value="overdue">Overdue</option>
                <option value="draft">Draft</option>
                <option value="void">Void</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Invoice #</th>
                    <th class="px-6 py-3 text-left">Issue Date</th>
                    <th class="px-6 py-3 text-left">Status</th>
                    <th class="px-6 py-3 text-right">Total</th>
                    <th class="px-6 py-3 text-right">Balance Due</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($invoices as $inv)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-semibold text-gray-900">{{ $inv->invoice_number }}</td>
                        <td class="px-6 py-3 text-gray-600">{{ $inv->issue_date->format('d M Y') }}</td>
                        <td class="px-6 py-3">
                                <span class="px-2 py-0.5 text-xs rounded-full uppercase font-medium
                                    {{ $inv->status === 'paid' ? 'bg-green-100 text-green-800' : ($inv->status === 'partially_paid' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700') }}">
                                    {{ str_replace('_', ' ', $inv->status) }}
                                </span>
                        </td>
                        <td class="px-6 py-3 text-right">{{ $sym }}{{ number_format($inv->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-right font-semibold">{{ $sym }}{{ number_format($inv->balance_due, 2) }}</td>
                        <td class="px-6 py-3 text-right space-x-3 text-xs font-medium">
                            <a href="{{ route('invoices.pdf.stream', $inv) }}" target="_blank" class="text-blue-700 hover:underline">View PDF</a>
                            @if(in_array($inv->status, ['sent', 'partially_paid', 'overdue']))
                                <a href="{{ route('payments.record', ['customer' => $customer->id, 'invoice' => $inv->id]) }}" class="text-emerald-700 hover:underline">Pay</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-6 text-center text-gray-500">No invoices found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Receipts History -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Receipts Issued ({{ $receipts->count() }})</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Receipt #</th>
                    <th class="px-6 py-3 text-left">Date</th>
                    <th class="px-6 py-3 text-left">Applied To</th>
                    <th class="px-6 py-3 text-right">Amount</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($receipts as $rcp)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-3 font-semibold text-gray-900">{{ $rcp->receipt_number }}</td>
                        <td class="px-6 py-3 text-gray-600">{{ $rcp->issue_date->format('d M Y') }}</td>
                        <td class="px-6 py-3 text-xs text-gray-600">
                            @foreach($rcp->payments as $pmt)
                                <div>{{ $pmt->invoice ? "Invoice {$pmt->invoice->invoice_number}" : 'Standalone Payment' }} ({{ strtoupper($pmt->payment_method) }})</div>
                            @endforeach
                        </td>
                        <td class="px-6 py-3 text-right font-semibold text-emerald-700">{{ $sym }}{{ number_format($rcp->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-right text-xs font-medium">
                            <a href="{{ route('receipts.pdf.stream', $rcp) }}" target="_blank" class="text-blue-700 hover:underline">Reprint Receipt</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-6 text-center text-gray-500">No receipts issued yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>