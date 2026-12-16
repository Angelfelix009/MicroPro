<?php

namespace Database\Seeders;

use App\Models\BusinessProfile;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        // Create default business profile & document numbering rules
        $business = BusinessProfile::firstOrCreate(
            ['name' => 'Microdev System'],
            [
                'tagline' => 'Enterprise Software & IT Solutions',
                'email' => 'olajide.felix@yahoo.com',
                'phone' => '+234 8168457817',
                'address' => 'Ibadan, Nigeria',
                'currency_code' => 'NGN',
                'currency_symbol' => '₦',
                'primary_color' => '#1D4ED8',
                'bank_details' => "Bank: United Bank For Africa(UBA)\nAccount Name: Microdev System\nAccount Number: 1021976642",
                'default_payment_terms' => 'Payment is due within 14 days of invoice date.',
            ]
        );

        $business->documentSetting()->firstOrCreate([], [
            'invoice_prefix' => '2026/',
            'next_invoice_number' => 21, // Continues after 2026/0011 reference
            'receipt_prefix' => 'RCP-2026/',
            'next_receipt_number' => 21,
            'default_tax_rate' => 7.50,
            'invoice_template' => 'microdev_classic',
        ]);
    }
}