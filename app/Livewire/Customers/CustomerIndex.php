<?php

namespace App\Livewire\Customers;

use App\Models\BusinessProfile;
use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerIndex extends Component
{
    use WithPagination;

public string $search = '';
public string $groupFilter = '';

    // Modal state for Create / Edit
public bool $showModal = false;
public ?int $editingCustomerId = null;
public string $name = '';
public string $company_name = '';
public string $email = '';
public string $phone = '';
public string $billing_address = '';
public string $notes = '';
public array $selectedGroups = [];

    // Inline Quick Group Creation
public string $newGroupName = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedGroupFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorize('customers.create');
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->authorize('customers.edit');
        $customer = Customer::with('groups')->findOrFail($id);

        $this->editingCustomerId = $customer->id;
        $this->name = $customer->name;
        $this->company_name = $customer->company_name ?? '';
        $this->email = $customer->email ?? '';
        $this->phone = $customer->phone ?? '';
        $this->billing_address = $customer->billing_address ?? '';
        $this->notes = $customer->notes ?? '';
        $this->selectedGroups = $customer->groups->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        $this->showModal = true;
    }

    public function createQuickGroup(): void
    {
        $this->authorize('groups.manage');
        $this->validate(['newGroupName' => 'required|string|max:100']);

        $business = BusinessProfile::firstOrFail();
        $group = CustomerGroup::firstOrCreate([
            'business_profile_id' => $business->id,
            'name' => trim($this->newGroupName),
        ]);

        $this->selectedGroups[] = (string) $group->id;
        $this->selectedGroups = array_unique($this->selectedGroups);
        $this->newGroupName = '';
    }

    public function saveCustomer(): void
    {
        $this->editingCustomerId
            ? $this->authorize('customers.edit')
            : $this->authorize('customers.create');

        $this->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('customers', 'email')->ignore($this->editingCustomerId)->whereNull('deleted_at'),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('customers', 'phone')->ignore($this->editingCustomerId)->whereNull('deleted_at'),
            ],
            'billing_address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
            'selectedGroups' => 'array',
        ]);

        $business = BusinessProfile::firstOrFail();

        $customer = Customer::updateOrCreate(
            ['id' => $this->editingCustomerId],
            [
                'business_profile_id' => $business->id,
                'name' => $this->name,
                'company_name' => $this->company_name ?: null,
                'email' => $this->email ?: null,
                'phone' => $this->phone ?: null,
                'billing_address' => $this->billing_address ?: null,
                'notes' => $this->notes ?: null,
            ]
        );

        $customer->groups()->sync($this->selectedGroups);

        $this->showModal = false;
        $this->resetForm();
        session()->flash('success', 'Customer record saved successfully.');
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingCustomerId',
            'name',
            'company_name',
            'email',
            'phone',
            'billing_address',
            'notes',
            'selectedGroups',
            'newGroupName',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $customers = Customer::with('groups')
            ->withSum(['invoices as total_invoiced' => fn ($q) => $q->where('status', '!=', 'void')], 'total_amount')
            ->withSum(['invoices as total_balance' => fn ($q) => $q->where('status', '!=', 'void')], 'balance_due')
            ->when($this->search, function ($query) {
        $term = '%' . trim($this->search) . '%';
        $query->where(function ($q) use ($term) {
            $q->where('name', 'like', $term)
                ->orWhere('company_name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term);
        });
    })
        ->when($this->groupFilter, function ($query) {
            $query->whereHas('groups', fn ($q) => $q->where('customer_groups.id', $this->groupFilter));
            })
        ->orderBy('name')
        ->paginate(15);

        return view('livewire.customers.customer-index', [
            'customers' => $customers,
            'groups' => CustomerGroup::orderBy('name')->get(),
            'business' => BusinessProfile::first(),
        ])->layout('layouts.app');
    }
}