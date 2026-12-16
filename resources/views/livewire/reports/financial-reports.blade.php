<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-6">
    @php $sym = $business->currency_symbol; @endphp

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Financial Reports & Exports</h1>
            <p class="text-sm text-gray-500">Filter revenue, collections, and unpaid receivables and export to Excel or PDF.</p>
        </div>

        @can('reports.export')
            <div class="flex gap-2">
                <button wire:click="exportExcel" class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-medium rounded-lg shadow-sm">
                    Export Excel (.xlsx)
                </button>
                <button wire:click="exportPdf" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm">
                    Export PDF
                </button>
            </div>
        @endcan
    </div>

    <!-- Filters -->
    <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-gray-600 mb-1">Report Type</label>
            <select wire:model.live="reportType" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="revenue_invoices">Invoiced Revenue (By Issue Date)</option>
                <option value="payments_collected">Payments Collected (Cash & Bank Receipts)</option>
                <option value="unpaid_balances">Outstanding & Unpaid Balances (All Open)</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">From Date</label>
            <input type="date" wire:model.live="dateFrom" class="w-full rounded-lg border-gray-300 text-sm" @disabled($reportType === 'unpaid_balances')>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">To Date</label>
            <input type="date" wire:model.live="dateTo" class="w-full rounded-lg border-gray-300 text-sm" @disabled($reportType === 'unpaid_balances')>
        </div>
    </div>

    <!-- Report Preview Table -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
            <span class="font-bold text-gray-800">{{ $report['title'] }}</span>
            <span class="text-sm font-bold text-blue-800">
                Report Total: {{ $sym }}{{ number_format($report['total'], 2) }}
            </span>
        </div>

        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-100 text-gray-600 uppercase text-xs font-semibold">
            <tr>
                @foreach($report['headers'] as $header)
                    <th class="px-5 py-3 text-left">{{ $header }}</th>
                @endforeach
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            @forelse($report['rows'] as $row)
                <tr class="hover:bg-gray-50">
                    @foreach($row as $cell)
                        <td class="px-5 py-3 text-gray-700">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['headers']) }}" class="px-6 py-8 text-center text-gray-500">
                        No records found for this period.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>