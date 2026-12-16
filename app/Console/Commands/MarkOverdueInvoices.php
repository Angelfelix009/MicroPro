<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';
    protected $description = 'Automatically flag unpaid invoices past their due date as overdue';

    public function handle(): int
    {
        $updated = Invoice::whereIn('status', ['sent', 'partially_paid'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => 'overdue']);

        $this->info("Marked {$updated} invoice(s) as overdue.");
        return self::SUCCESS;
    }
}