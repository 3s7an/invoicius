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
        Schema::table('automatizations', function (Blueprint $table) {
            $table->json('items')->nullable()->after('type');
        });

        // Items used to be names only; quantity and price were always 1 and 0.
        DB::table('automatizations')
            ->leftJoin('users', 'users.id', '=', 'automatizations.user_id')
            ->whereNotNull('automatizations.item_names')
            ->select('automatizations.id', 'automatizations.item_names', 'users.default_vat_type_id')
            ->orderBy('automatizations.id')
            ->get()
            ->each(function (object $row): void {
                $items = array_map(fn (string $name): array => [
                    'name' => $name,
                    'quantity' => 1,
                    'unit' => 'hrs',
                    'unit_price' => 0,
                    'vat_type_id' => $row->default_vat_type_id,
                ], json_decode($row->item_names, true) ?? []);

                DB::table('automatizations')->where('id', $row->id)->update(['items' => json_encode($items)]);
            });

        Schema::table('automatizations', function (Blueprint $table) {
            $table->dropColumn('item_names');
        });
    }

    /**
     * Restores the item names. Quantities and prices are lost.
     */
    public function down(): void
    {
        Schema::table('automatizations', function (Blueprint $table) {
            $table->json('item_names')->nullable()->after('type');
        });

        DB::table('automatizations')->whereNotNull('items')->orderBy('id')->get(['id', 'items'])
            ->each(function (object $row): void {
                DB::table('automatizations')->where('id', $row->id)->update([
                    'item_names' => json_encode(array_column(json_decode($row->items, true) ?? [], 'name')),
                ]);
            });

        Schema::table('automatizations', function (Blueprint $table) {
            $table->dropColumn('items');
        });
    }
};
