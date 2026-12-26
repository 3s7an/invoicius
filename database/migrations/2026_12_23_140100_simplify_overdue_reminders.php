<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The reminder is a single on/off switch: keep one per user, preferably an active one.
        DB::table('automatizations')
            ->where('type', 'invoice_due_reminder')
            ->whereNull('deleted_at')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get(['id', 'user_id'])
            ->groupBy('user_id')
            ->each(function ($reminders): void {
                DB::table('automatizations')
                    ->whereIn('id', $reminders->skip(1)->pluck('id'))
                    ->update(['deleted_at' => now()]);
            });

        Schema::table('automatizations', function (Blueprint $table) {
            $table->dropIndex(['due_offset_days']);
            $table->dropColumn('due_offset_days');
        });
    }

    /**
     * Restores the column. The offsets and the extra reminders are lost.
     */
    public function down(): void
    {
        Schema::table('automatizations', function (Blueprint $table) {
            $table->integer('due_offset_days')->nullable()->after('date_trigger');
            $table->index('due_offset_days');
        });
    }
};
