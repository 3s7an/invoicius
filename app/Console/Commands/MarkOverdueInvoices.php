<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Command;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Mark sent invoices past their due date as overdue';

    public function handle(InvoiceService $invoiceService): int
    {
        $this->info('Invoices marked as overdue: '.$invoiceService->markOverdueInvoices());

        return self::SUCCESS;
    }
}
