<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_inputs') && Schema::hasColumn('sales_inputs', 'stock_area')) {
            DB::statement("ALTER TABLE `sales_inputs` MODIFY COLUMN `stock_area` ENUM('display', 'gudang', 'record') NOT NULL DEFAULT 'display'");

            // Pindahkan semua data historis sistem internal (inputan PIC Ramayana / Excel sebelum pemisahan real counter)
            // ke bucket 'record' tanpa menghapus 1 baris pun, hanya sebagai referensi stok internal Record.
            DB::table('sales_inputs')
                ->where('created_at', '<', '2026-12-08 10:00:00')
                ->update(['stock_area' => 'record']);
        }

        if (Schema::hasTable('incoming_stocks') && Schema::hasColumn('incoming_stocks', 'stock_area')) {
            DB::statement("ALTER TABLE `incoming_stocks` MODIFY COLUMN `stock_area` ENUM('display', 'gudang', 'record') NOT NULL DEFAULT 'gudang'");

            DB::table('incoming_stocks')
                ->where('created_at', '<', '2026-12-08 10:00:00')
                ->update(['stock_area' => 'record']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_inputs') && Schema::hasColumn('sales_inputs', 'stock_area')) {
            DB::table('sales_inputs')->where('stock_area', 'record')->update(['stock_area' => 'display']);
            DB::statement("ALTER TABLE `sales_inputs` MODIFY COLUMN `stock_area` ENUM('display', 'gudang') NOT NULL DEFAULT 'display'");
        }

        if (Schema::hasTable('incoming_stocks') && Schema::hasColumn('incoming_stocks', 'stock_area')) {
            DB::table('incoming_stocks')->where('stock_area', 'record')->update(['stock_area' => 'gudang']);
            DB::statement("ALTER TABLE `incoming_stocks` MODIFY COLUMN `stock_area` ENUM('display', 'gudang') NOT NULL DEFAULT 'gudang'");
        }
    }
};
