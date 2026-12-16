<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionManager extends Component
{
    // Role Editor
public ?int $selectedRoleId = null;
public string $newRoleName = '';
public array $rolePermissions = [];

    // New Staff User Form
public string $userName = '';
public string $userEmail = '';
public string $userPassword = '';
public string $userRole = 'Staff';

    public function mount(): void
    {
        $this->authorize('roles.manage');
        $firstRole = Role::where('name', '!=', 'Super Admin')->first() ?? Role::first();
        if ($firstRole) {
            $this->selectRole($firstRole->id);
        }
    }

    public function selectRole(int $roleId): void
    {
        $role = Role::with('permissions')->findOrFail($roleId);
        $this->selectedRoleId = $role->id;
        $this->rolePermissions = $role->permissions->pluck('name')->toArray();
    }

    public function createRole(): void
    {
        $this->authorize('roles.manage');
        $this->validate(['newRoleName' => 'required|string|max:60|unique:roles,name']);

        $role = Role::create(['name' => trim($this->newRoleName), 'guard_name' => 'web']);
        $this->newRoleName = '';
        $this->selectRole($role->id);
        session()->flash('success', "Role '{$role->name}' created.");
    }

    public function saveRolePermissions(): void
    {
        $this->authorize('roles.manage');
        $role = Role::findOrFail($this->selectedRoleId);

        if ($role->name === 'Super Admin') {
            session()->flash('error', 'Super Admin automatically holds all system permissions.');
            return;
        }

        $role->syncPermissions($this->rolePermissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        session()->flash('success', "Permissions updated for '{$role->name}'.");
    }

    public function createUser(): void
    {
        $this->authorize('users.manage');

        $this->validate([
            'userName' => 'required|string|max:255',
            'userEmail' => 'required|email|unique:users,email',
            'userPassword' => 'required|string|min:8',
            'userRole' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $this->userName,
            'email' => $this->userEmail,
            'password' => Hash::make($this->userPassword),
        ]);

        $user->assignRole($this->userRole);

        $this->reset(['userName', 'userEmail', 'userPassword']);
        session()->flash('success', "Staff account '{$user->name}' created with role '{$this->userRole}'.");
    }

    public function updateUserRole(int $userId, string $roleName): void
    {
        $this->authorize('users.manage');
        $user = User::findOrFail($userId);
        $user->syncRoles([$roleName]);
        session()->flash('success', "Updated role for {$user->name} to {$roleName}.");
    }

    public function render()
    {
        return view('livewire.settings.role-permission-manager', [
            'roles' => Role::orderBy('id')->get(),
            'permissions' => Permission::orderBy('name')->get(),
            'users' => User::with('roles')->orderBy('name')->get(),
        ])->layout('layouts.app');
    }
}