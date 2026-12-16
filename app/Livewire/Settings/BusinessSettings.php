<?php

namespace App\Livewire\Settings;

use App\Models\BusinessProfile;
use App\Models\CatalogItem;
use Livewire\Component;
use Livewire\WithFileUploads;

class BusinessSettings extends Component
{
    use WithFileUploads;

    // Business Profile
public string $name = '';
public string $tagline = '';
public string $email = '';
public string $phone = '';
public string $address = '';
public string $tax_id = '';
public string $currency_code = 'NGN';
public string $currency_symbol = '₦';
public string $primary_color = '#1D4ED8';
public string $bank_details = '';
public string $default_payment_terms = '';
    public $logo;
public ?string $existing_logo_path = null;

    // Document Numbering
public string $invoice_prefix = '2026/';
public int $next_invoice_number = 1;
public string $receipt_prefix = 'RCP-2026/';
public int $next_receipt_number = 1;
public float $default_tax_rate = 0;

    // Catalog Item Form
public string $item_sku = '';
public string $item_name = '';
public string $item_description = '';
public float $item_price = 0;
public bool $item_taxable = false;

    public function mount(): void
    {
        $this->authorize('settings.manage');

        $biz = BusinessProfile::with('documentSetting')->firstOrFail();
        $this->name = $biz->name;
        $this->tagline = $biz->tagline ?? '';
        $this->email = $biz->email ?? '';
        $this->phone = $biz->phone ?? '';
        $this->address = $biz->address ?? '';
        $this->tax_id = $biz->tax_id ?? '';
        $this->currency_code = $biz->currency_code;
        $this->currency_symbol = $biz->currency_symbol;
        $this->primary_color = $biz->primary_color;
        $this->bank_details = $biz->bank_details ?? '';
        $this->default_payment_terms = $biz->default_payment_terms ?? '';
        $this->existing_logo_path = $biz->logo_path;

        if ($biz->documentSetting) {
            $this->invoice_prefix = $biz->documentSetting->invoice_prefix;
            $this->next_invoice_number = $biz->documentSetting->next_invoice_number;
            $this->receipt_prefix = $biz->documentSetting->receipt_prefix;
            $this->next_receipt_number = $biz->documentSetting->next_receipt_number;
            $this->default_tax_rate = (float) $biz->documentSetting->default_tax_rate;
        }
    }

    public function saveSettings(): void
    {
        $this->authorize('settings.manage');

        $this->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'currency_code' => 'required|string|max:10',
            'currency_symbol' => 'required|string|max:10',
            'primary_color' => 'required|string|max:20',
            'logo' => 'nullable|image|max:2048',
            'invoice_prefix' => 'required|string|max:30',
            'next_invoice_number' => 'required|integer|min:1',
            'receipt_prefix' => 'required|string|max:30',
            'next_receipt_number' => 'required|integer|min:1',
            'default_tax_rate' => 'required|numeric|min:0|max:100',
        ]);

        $biz = BusinessProfile::firstOrFail();

        $logoPath = $biz->logo_path;
        if ($this->logo) {
            $logoPath = $this->logo->store('logos', 'public');
            $this->existing_logo_path = $logoPath;
        }

        $biz->update([
            'name' => $this->name,
            'tagline' => $this->tagline ?: null,
            'logo_path' => $logoPath,
            'email' => $this->email ?: null,
            'phone' => $this->phone ?: null,
            'address' => $this->address ?: null,
            'tax_id' => $this->tax_id ?: null,
            'currency_code' => $this->currency_code,
            'currency_symbol' => $this->currency_symbol,
            'primary_color' => $this->primary_color,
            'bank_details' => $this->bank_details ?: null,
            'default_payment_terms' => $this->default_payment_terms ?: null,
        ]);

        $biz->documentSetting()->updateOrCreate([], [
            'invoice_prefix' => $this->invoice_prefix,
            'next_invoice_number' => $this->next_invoice_number,
            'receipt_prefix' => $this->receipt_prefix,
            'next_receipt_number' => $this->next_receipt_number,
            'default_tax_rate' => $this->default_tax_rate,
        ]);

        session()->flash('success', 'Business profile and numbering settings saved.');
    }

    public function addCatalogItem(): void
    {
        $this->authorize('catalog.manage');

        $this->validate([
            'item_name' => 'required|string|max:255',
            'item_price' => 'required|numeric|min:0',
        ]);

        $biz = BusinessProfile::firstOrFail();

        CatalogItem::create([
            'business_profile_id' => $biz->id,
            'sku' => $this->item_sku ?: null,
            'name' => $this->item_name,
            'description' => $this->item_description ?: null,
            'unit_price' => $this->item_price,
            'is_taxable' => $this->item_taxable,
        ]);

        $this->reset(['item_sku', 'item_name', 'item_description', 'item_price', 'item_taxable']);
        session()->flash('success', 'Catalog item added.');
    }

    public function deleteCatalogItem(int $id): void
    {
        $this->authorize('catalog.manage');
        CatalogItem::findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.settings.business-settings', [
            'catalogItems' => CatalogItem::orderBy('name')->get(),
        ])->layout('layouts.app');
    }
}