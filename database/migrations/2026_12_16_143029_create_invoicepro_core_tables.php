<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Business Profiles (Supports Single or Multi-Business expansion)
        Schema::create('business_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('currency_code', 10)->default('NGN');
            $table->string('currency_symbol', 10)->default('₦');
            $table->string('primary_color', 20)->default('#1D4ED8'); // Microdev Blue accent
            $table->text('bank_details')->nullable();
            $table->text('default_payment_terms')->nullable();
            $table->timestamps();
        });

        // 2. Document Numbering & Preferences
        Schema::create('document_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_prefix')->default('2026/');
            $table->unsignedInteger('next_invoice_number')->default(1);
            $table->string('receipt_prefix')->default('RCP-2026/');
            $table->unsignedInteger('next_receipt_number')->default(1);
            $table->decimal('default_tax_rate', 5, 2)->default(0.00);
            $table->string('invoice_template')->default('microdev_classic');
            $table->timestamps();
        });

        // 3. Customers & Groups
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('company_name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable()->index();
            $table->text('billing_address')->nullable();
            $table->decimal('wallet_credit', 15, 2)->default(0.00); // Overpayment credit
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('customer_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_group_members', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_group_id')->constrained()->cascadeOnDelete();
            $table->primary(['customer_id', 'customer_group_id']);
        });

        // 4. Reusable Product / Service Catalog
        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('unit_price', 15, 2);
            $table->boolean('is_taxable')->default(false);
            $table->timestamps();
        });

        // 5. Invoices & Line Items
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('invoice_number')->unique();
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->enum('status', ['draft', 'sent', 'partially_paid', 'paid', 'overdue', 'void'])->default('draft');
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->enum('discount_type', ['fixed', 'percentage'])->default('fixed');
            $table->decimal('discount_value', 15, 2)->default(0.00);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('tax_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);
            $table->decimal('amount_paid', 15, 2)->default(0.00);
            $table->decimal('balance_due', 15, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->text('payment_terms')->nullable();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->timestamps();
        });

        // 6. Payments & Receipts (Strict Accounting Separation)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('recorded_by')->constrained('users');
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('payment_method'); // cash, bank_transfer, pos, card, wallet_credit
            $table->string('transaction_reference')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users');
            $table->string('receipt_number')->unique();
            $table->date('issue_date');
            $table->decimal('total_amount', 15, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('receipt_payments', function (Blueprint $table) {
            $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->primary(['receipt_id', 'payment_id']);
        });

        // 7. Credit Notes (Audit-safe invoice adjustments)
        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->string('credit_note_number')->unique();
            $table->decimal('amount', 15, 2);
            $table->text('reason');
            $table->date('issue_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_notes');
        Schema::dropIfExists('receipt_payments');
        Schema::dropIfExists('receipts');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('customer_group_members');
        Schema::dropIfExists('customer_groups');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('document_settings');
        Schema::dropIfExists('business_profiles');
    }
};