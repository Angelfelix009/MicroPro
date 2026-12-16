<div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8 space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Roles, Permissions & Staff Access</h1>
        <p class="text-sm text-gray-500">Control granular staff access powered by Spatie Permissions.</p>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 text-green-800 border border-green-200 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-lg bg-red-50 text-red-800 border border-red-200 text-sm">{{ session('error') }}</div>
@endif

<!-- Role & Permission Matrix -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <h2 class="font-bold text-gray-900">System Roles</h2>
            <div class="space-y-1.5">
                @foreach($roles as $role)
                    <button wire:click="selectRole({{ $role->id }})"
                            class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium flex justify-between items-center {{ $selectedRoleId === $role->id ? 'bg-blue-700 text-white' : 'hover:bg-gray-100 text-gray-700' }}">
                        <span>{{ $role->name }}</span>
                        <span class="text-xs opacity-75">{{ $role->name === 'Super Admin' ? 'All' : $role->permissions->count() }}</span>
                    </button>
                @endforeach
            </div>

            <form wire:submit="createRole" class="pt-3 border-t flex gap-2">
                <input type="text" wire:model="newRoleName" placeholder="New role name..." class="flex-1 rounded-lg border-gray-300 text-xs">
                <button type="submit" class="px-3 py-1.5 bg-gray-900 text-white rounded-lg text-xs font-medium">+ Add</button>
            </form>
        </div>

        <div class="lg:col-span-2 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
            <div class="flex justify-between items-center border-b pb-3">
                <h2 class="font-bold text-gray-900">Assigned Permissions</h2>
                <button wire:click="saveRolePermissions" class="px-4 py-1.5 bg-blue-700 hover:bg-blue-800 text-white text-xs font-medium rounded-lg">
                    Save Permissions
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($permissions as $perm)
                    <label class="flex items-center gap-2 p-2 rounded border border-gray-100 hover:bg-gray-50 text-xs text-gray-700">
                        <input type="checkbox" value="{{ $perm->name }}" wire:model="rolePermissions" class="rounded border-gray-300 text-blue-700">
                        <span class="font-mono">{{ $perm->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Staff Accounts Management -->
    <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-6">
        <h2 class="font-bold text-gray-900">Staff Accounts</h2>

        <form wire:submit="createUser" class="grid grid-cols-1 md:grid-cols-5 gap-3 bg-gray-50 p-4 rounded-lg border border-gray-200">
            <input type="text" wire:model="userName" placeholder="Staff Full Name" class="rounded-lg border-gray-300 text-sm">
            <input type="email" wire:model="userEmail" placeholder="Email Address" class="rounded-lg border-gray-300 text-sm">
            <input type="password" wire:model="userPassword" placeholder="Temp Password (8+ chars)" class="rounded-lg border-gray-300 text-sm">
            <select wire:model="userRole" class="rounded-lg border-gray-300 text-sm">
                @foreach($roles as $role)
                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-sm font-medium">
                + Add Staff
            </button>
        </form>

        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
            <tr>
                <th class="px-4 py-2.5 text-left">Name</th>
                <th class="px-4 py-2.5 text-left">Email</th>
                <th class="px-4 py-2.5 text-left">Assigned Role</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
            @foreach($users as $user)
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-900">{{ $user->name }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $user->email }}</td>
                    <td class="px-4 py-3">
                        <select wire:change="updateUserRole({{ $user->id }}, $event.target.value)" class="rounded-lg border-gray-300 text-xs">
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}" @selected($user->hasRole($role->name))>
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>