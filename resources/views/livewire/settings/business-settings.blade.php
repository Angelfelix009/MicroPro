<div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Business Settings & Service Catalog</h1>
        <p class="text-sm text-gray-500">Configure company branding, bank details, document prefixes, and preset items.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 text-green-800 border border-green-200 text-sm">{{ session('success') }}</div>
    @endif

    <form wire:submit="saveSettings" class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-6">
        <h2 class="font-bold text-gray-900 border-b pb-2">Company Identity & Document Branding</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Business Name *</label>
                <input type="text" wire:model="name" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tagline</label>
                <input type="text" wire:model="tagline" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Brand Accent Color</label>
                <div class="flex items-center gap-2">
                    <input type="color" wire:model="primary_color" class="h-9 w-14 rounded border-gray-300">
                    <input type="text" wire:model="primary_color" class="flex-1 rounded-lg border-gray-300 text-sm font-mono">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" wire:model="email" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                <input type="text" wire:model="phone" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Business Logo</label>
                <input type="file" wire:model="logo" accept="image/*" class="w-full text-xs text-gray-600">
                @if($existing_logo_path)
                    <img src="{{ asset('storage/' . $existing_logo_path) }}" class="h-10 mt-2 object-contain">
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Business Address</label>
                <textarea wire:model="address" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Bank Payment Instructions</label>
                <textarea wire:model="bank_details" rows="3" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
            </div>
        </div>

        <h2 class="font-bold text-gray-900 border-b pb-2 pt-2">Currency & Sequential Numbering</h2>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Currency Symbol</label>
                <input type="text" wire:model="currency_symbol" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Invoice Prefix</label>
                <input type="text" wire:model="invoice_prefix" class="w-full rounded-lg border-gray-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Next Invoice #</label>
                <input type="number" wire:model="next_invoice_number" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Receipt Prefix</label>
                <input type="text" wire:model="receipt_prefix" class="w-full rounded-lg border-gray-300 text-sm font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Default Tax (%)</label>
                <input type="number" step="0.01" wire:model="default_tax_rate" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm">
                Save Business Settings
            </button>
        </div>
    </form>

    <!-- Reusable Product / Service Catalog -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-5">
        <h2 class="font-bold text-gray-900">Reusable Product & Service Catalog</h2>

        <form wire:submit="addCatalogItem" class="grid grid-cols-1 md:grid-cols-5 gap-3 bg-gray-50 p-4 rounded-lg border">
            <input type="text" wire:model="item_sku" placeholder="SKU (Optional)" class="rounded-lg border-gray-300 text-sm">
            <input type="text" wire:model="item_name" placeholder="Product / Service Name *" class="rounded-lg border-gray-300 text-sm">
            <input type="text" wire:model="item_description" placeholder="Short Description" class="rounded-lg border-gray-300 text-sm">
            <input type="number" step="0.01" wire:model="item_price" placeholder="Unit Price ({{ $currency_symbol }})" class="rounded-lg border-gray-300 text-sm">
            <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-black text-white rounded-lg text-sm font-medium">
                + Add Item
            </button>
        </form>

        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
            <tr>
                <th class="px-4 py-2 text-left">SKU</th>
                <th class="px-4 py-2 text-left">Item / Service</th>
                <th class="px-4 py-2 text-right">Default Price</th>
                <th class="px-4 py-2 text-right">Action</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            @forelse($catalogItems as $item)
                <tr>
                    <td class="px-4 py-2.5 font-mono text-xs text-gray-500">{{ $item->sku ?? '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="font-medium text-gray-900">{{ $item->name }}</div>
                        @if($item->description)<div class="text-xs text-gray-500">{{ $item->description }}</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-right font-semibold">{{ $currency_symbol }}{{ number_format($item->unit_price, 2) }}</td>
                    <td class="px-4 py-2.5 text-right">
                        <button wire:click="deleteCatalogItem({{ $item->id }})" class="text-xs text-red-600 hover:underline">Remove</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No catalog items added yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>