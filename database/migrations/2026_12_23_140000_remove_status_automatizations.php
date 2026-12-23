<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Overdue invoices are now marked by the app itself, for every user.
        DB::table('automatizations')->where('type', 'invoice_status_auto_update')->delete();
    }

    /**
     * The deleted rows cannot be restored.
     */
    public function down(): void
    {
    }
};
