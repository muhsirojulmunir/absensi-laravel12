<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('stock_reconciliations')) {
            Schema::create('stock_reconciliations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('location_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('sales_input_id')->nullable();
                $table->date('sale_date')->index();
                $table->string('sku');
                $table->string('kode_barang')->nullable();
                $table->string('warna')->default('');
                $table->string('size')->default('');
                $table->string('satuan', 20)->default('PSG');
                $table->integer('sold_qty');
                $table->integer('shortfall_qty');
                $table->unsignedBigInteger('nominal')->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->string('resolution_note')->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reconciliations');
    }
};
