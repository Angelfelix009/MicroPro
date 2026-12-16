<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
@php $sym = $business->currency_symbol; @endphp

<!-- Top Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $business->name }} — Overview</h1>
            <p class="text-sm text-gray-500">Financial snapshot, recent invoices, and payment activity.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @can('invoices.create')
                <a href="{{ route('invoices.create') }}" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm">
                    + New Invoice
                </a>
            @endcan
            @can('payments.record')
                <a href="{{ route('payments.record') }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-sm">
                    + Record Payment
                </a>
            @endcan
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Total Payments Received</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $sym }}{{ number_format($stats['total_received'], 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ $stats['receipts_count'] }} receipts issued</div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Outstanding Balances</div>
            <div class="text-2xl font-bold text-red-600 mt-1">{{ $sym }}{{ number_format($stats['outstanding_balance'], 2) }}</div>
            <div class="text-xs text-gray-400 mt-1">{{ $stats['overdue_count'] }} overdue invoices</div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Invoices Issued</div>
            <div class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($stats['invoices_count']) }}</div>
            <div class="text-xs text-gray-400 mt-1">Excludes voided drafts</div>
        </div>

        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="text-xs font-semibold text-gray-500 uppercase">Active Customers</div>
            <div class="text-2xl font-bold text-blue-700 mt-1">{{ number_format($stats['customers']) }}</div>
            <div class="text-xs text-gray-400 mt-1">Registered profiles</div>
        </div>
    </div>

    <!-- Recent Activity Split Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Invoices -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="font-bold text-gray-900">Recent Invoices</h2>
                <a href="{{ route('archive.index') }}" class="text-xs text-blue-700 hover:underline">View All &rarr;</a>
            </div>
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-left">Invoice #</th>
                    <th class="px-4 py-2.5 text-left">Customer</th>
                    <th class="px-4 py-2.5 text-right">Total</th>
                    <th class="px-4 py-2.5 text-right">PDF</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($recentInvoices as $inv)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $inv->invoice_number }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $inv->customer->name }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ $sym }}{{ number_format($inv->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('invoices.pdf.stream', $inv) }}" target="_blank" class="text-blue-700 hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No invoices yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <!-- Recent Payments -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                <h2 class="font-bold text-gray-900">Recent Payments & Receipts</h2>
                <a href="{{ route('archive.index', ['docType' => 'receipts']) }}" class="text-xs text-blue-700 hover:underline">View All &rarr;</a>
            </div>
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-gray-50 text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-2.5 text-left">Customer</th>
                    <th class="px-4 py-2.5 text-left">Method</th>
                    <th class="px-4 py-2.5 text-right">Amount</th>
                    <th class="px-4 py-2.5 text-right">Receipt</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($recentPayments as $pmt)
                    <tr>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $pmt->customer->name }}</td>
                        <td class="px-4 py-3 uppercase text-gray-500">{{ str_replace('_', ' ', $pmt->payment_method) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-emerald-700">{{ $sym }}{{ number_format($pmt->amount, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($pmt->receipts->first())
                                <a href="{{ route('receipts.pdf.stream', $pmt->receipts->first()) }}" target="_blank" class="text-blue-700 hover:underline">
                                    {{ $pmt->receipts->first()->receipt_number }}
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No payments recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>