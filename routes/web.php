<?php

use App\Http\Controllers\DatabaseBackupController;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\ReceiptPdfController;
use App\Livewire\Archive\DocumentArchive;
use App\Livewire\Customers\CustomerIndex;
use App\Livewire\Customers\CustomerShow;
use App\Livewire\Dashboard;
use App\Livewire\Invoices\CreateInvoice;
use App\Livewire\Payments\RecordPayment;
use App\Livewire\Reports\FinancialReports;
use App\Livewire\Settings\BusinessSettings;
use App\Livewire\Settings\RolePermissionManager;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::view('profile', 'profile')->name('profile');
    // Customers
    Route::get('/customers', CustomerIndex::class)->middleware('can:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', CustomerShow::class)->middleware('can:customers.view')->name('customers.show');

    // Invoices & PDFs
    Route::get('/invoices/create/{customer?}', CreateInvoice::class)->middleware('can:invoices.create')->name('invoices.create');
    Route::get('/invoices/{invoice}/pdf', [InvoicePdfController::class, 'stream'])->middleware('can:invoices.view')->name('invoices.pdf.stream');
    Route::get('/invoices/{invoice}/download', [InvoicePdfController::class, 'download'])->middleware('can:invoices.view')->name('invoices.pdf.download');

    // Payments & Receipts
    Route::get('/payments/record/{customer?}/{invoice?}', RecordPayment::class)->middleware('can:payments.record')->name('payments.record');
    Route::get('/receipts/{receipt}/pdf', [ReceiptPdfController::class, 'stream'])->middleware('can:receipts.reprint')->name('receipts.pdf.stream');
    Route::get('/receipts/{receipt}/download', [ReceiptPdfController::class, 'download'])->middleware('can:receipts.reprint')->name('receipts.pdf.download');

    // Archive & Reports
    Route::get('/archive', DocumentArchive::class)->middleware('can:invoices.view')->name('archive.index');
    Route::get('/reports', FinancialReports::class)->middleware('can:reports.view')->name('reports.index');

    // Settings, Spatie Roles & Database Backups
    Route::get('/settings/business', BusinessSettings::class)->middleware('can:settings.manage')->name('settings.business');
    Route::get('/settings/roles', RolePermissionManager::class)->middleware('can:roles.manage')->name('settings.roles');

    Route::prefix('settings/backups')->name('backups.')->middleware('can:database.backup')->group(function () {
        Route::get('/', [DatabaseBackupController::class, 'index'])->name('index');
        Route::post('/run', [DatabaseBackupController::class, 'store'])->name('store');
        Route::get('/download/{filename}', [DatabaseBackupController::class, 'download'])->name('download');
        Route::delete('/{filename}', [DatabaseBackupController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/auth.php';