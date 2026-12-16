<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Customers</h1>
            <p class="text-sm text-gray-500">Manage customer profiles, group categories, and balances.</p>
        </div>

        @can('customers.create')
            <button wire:click="openCreateModal" class="inline-flex items-center px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm">
                + Add Customer
            </button>
        @endcan
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 rounded-lg bg-green-50 text-green-800 border border-green-200 text-sm">
            {{ session('success') }}
        </div>
    @endif

<!-- Search & Group Filter Bar -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 mb-6 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="md:col-span-2">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Search by customer name, company, phone, or email to avoid duplicates..."
                   class="w-full rounded-lg border-gray-300 text-sm focus:ring-blue-600 focus:border-blue-600">
        </div>
        <div>
            <select wire:model.live="groupFilter" class="w-full rounded-lg border-gray-300 text-sm">
                <option value="">All Customer Groups</option>
                @foreach($groups as $group)
                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Customer Table -->
    <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
            <tr>
                <th class="px-6 py-3 text-left">Customer / Company</th>
                <th class="px-6 py-3 text-left">Contact</th>
                <th class="px-6 py-3 text-left">Groups</th>
                <th class="px-6 py-3 text-right">Total Billed</th>
                <th class="px-6 py-3 text-right">Balance Due</th>
                <th class="px-6 py-3 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            @forelse($customers as $customer)
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4">
                        <a href="{{ route('customers.show', $customer) }}" class="font-semibold text-blue-700 hover:underline">
                            {{ $customer->name }}
                        </a>
                        @if($customer->company_name)
                            <div class="text-xs text-gray-500">{{ $customer->company_name }}</div>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-gray-600 text-xs">
                        @if($customer->phone)<div>{{ $customer->phone }}</div>@endif
                        @if($customer->email)<div>{{ $customer->email }}</div>@endif
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex flex-wrap gap-1">
                            @foreach($customer->groups as $grp)
                                <span class="px-2 py-0.5 text-xs rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                                        {{ $grp->name }}
                                    </span>
                            @endforeach
                        </div>
                    </td>
                    <td class="px-6 py-4 text-right font-medium text-gray-800">
                        {{ $business->currency_symbol }}{{ number_format($customer->total_invoiced ?? 0, 2) }}
                    </td>
                    <td class="px-6 py-4 text-right font-semibold {{ ($customer->total_balance ?? 0) > 0 ? 'text-red-600' : 'text-green-600' }}">
                        {{ $business->currency_symbol }}{{ number_format($customer->total_balance ?? 0, 2) }}
                    </td>
                    <td class="px-6 py-4 text-right space-x-3 text-xs font-medium">
                        <a href="{{ route('customers.show', $customer) }}" class="text-gray-700 hover:text-blue-700">Profile</a>
                        @can('customers.edit')
                            <button wire:click="openEditModal({{ $customer->id }})" class="text-blue-700 hover:underline">Edit</button>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">No matching customers found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-gray-200">
            {{ $customers->links() }}
        </div>
    </div>

    <!-- Create / Edit Customer Modal -->
    @if($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center border-b pb-3">
                    <h2 class="text-lg font-bold text-gray-900">
                        {{ $editingCustomerId ? 'Edit Customer' : 'Register New Customer' }}
                    </h2>
                    <button wire:click="$set('showModal', false)" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
                </div>

                <form wire:submit="saveCustomer" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full / Contact Name *</label>
                            <input type="text" wire:model="name" class="w-full rounded-lg border-gray-300 text-sm">
                            @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Company / Organization</label>
                            <input type="text" wire:model="company_name" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                            <input type="text" wire:model="phone" class="w-full rounded-lg border-gray-300 text-sm">
                            @error('phone') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <input type="email" wire:model="email" class="w-full rounded-lg border-gray-300 text-sm">
                            @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Billing Address</label>
                        <textarea wire:model="billing_address" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                    </div>

                    <!-- Multi-Group Selection -->
                    <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Customer Groups (Select one or more)</label>
                        <div class="flex flex-wrap gap-3">
                            @foreach($groups as $group)
                                <label class="inline-flex items-center gap-1.5 text-xs text-gray-700">
                                    <input type="checkbox" value="{{ $group->id }}" wire:model="selectedGroups" class="rounded border-gray-300 text-blue-700">
                                    {{ $group->name }}
                                </label>
                            @endforeach
                        </div>

                        @can('groups.manage')
                            <div class="flex gap-2 pt-2">
                                <input type="text" wire:model="newGroupName" placeholder="New group name (e.g. Corporate, VIP)..." class="rounded border-gray-300 text-xs flex-1">
                                <button type="button" wire:click="createQuickGroup" class="px-3 py-1 bg-gray-800 text-white rounded text-xs">
                                    + Add Group
                                </button>
                            </div>
                        @endcan
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Internal Notes</label>
                        <textarea wire:model="notes" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t">
                        <button type="button" wire:click="$set('showModal', false)" class="px-4 py-2 border rounded-lg text-sm text-gray-700">Cancel</button>
                        <button type="submit" class="px-5 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-sm font-medium">
                            Save Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>