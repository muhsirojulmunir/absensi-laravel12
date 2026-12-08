<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_inputs')) {
            Schema::table('sales_inputs', function (Blueprint $table) {
                if (!Schema::hasColumn('sales_inputs', 'location_id')) {
                    $table->unsignedBigInteger('location_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('sales_inputs', 'stock_area')) {
                    $table->string('stock_area', 20)->default('display')->after('type');
                }
            });

            Schema::table('sales_inputs', function (Blueprint $table) {
                try {
                    $table->index(['location_id', 'stock_area', 'date'], 'idx_sales_loc_area_date');
                } catch (\Throwable $e) {
                    // Index sudah ada
                }
            });

            // Perluas ENUM type untuk mendukung transfer antar gudang-display & penyesuaian anti-minus
            DB::statement("ALTER TABLE sales_inputs MODIFY COLUMN type ENUM('stock_in', 'sale', 'incoming', 'transfer_in', 'transfer_out', 'adjustment_in', 'adjustment_out') DEFAULT 'sale'");

            // Backfill location_id dari user terkait agar data stok & penjualan lama terikat ke toko
            DB::statement("
                UPDATE sales_inputs si
                INNER JOIN users u ON u.id = si.user_id
                SET si.location_id = u.location_id
                WHERE si.location_id IS NULL AND u.location_id IS NOT NULL
            ");
        }

        if (Schema::hasTable('incoming_stocks')) {
            Schema::table('incoming_stocks', function (Blueprint $table) {
                if (!Schema::hasColumn('incoming_stocks', 'location_id')) {
                    $table->unsignedBigInteger('location_id')->nullable()->after('user_id');
                }
                if (!Schema::hasColumn('incoming_stocks', 'stock_area')) {
                    $table->string('stock_area', 20)->default('gudang')->after('location_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('incoming_stocks')) {
            Schema::table('incoming_stocks', function (Blueprint $table) {
                if (Schema::hasColumn('incoming_stocks', 'stock_area')) {
                    $table->dropColumn('stock_area');
                }
                if (Schema::hasColumn('incoming_stocks', 'location_id')) {
                    $table->dropColumn('location_id');
                }
            });
        }

        if (Schema::hasTable('sales_inputs')) {
            Schema::table('sales_inputs', function (Blueprint $table) {
                if (Schema::hasColumn('sales_inputs', 'stock_area')) {
                    $table->dropIndex('idx_sales_loc_area_date');
                    $table->dropColumn('stock_area');
                }
                if (Schema::hasColumn('sales_inputs', 'location_id')) {
                    $table->dropColumn('location_id');
                }
            });
        }
    }
};
