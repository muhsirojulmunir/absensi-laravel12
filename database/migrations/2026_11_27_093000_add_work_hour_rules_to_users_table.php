<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'enforce_min_work_hours')) {
                    $table->boolean('enforce_min_work_hours')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('users', 'min_work_hours')) {
                    $table->decimal('min_work_hours', 4, 1)->nullable()->after('enforce_min_work_hours');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'min_work_hours')) {
                    $table->dropColumn('min_work_hours');
                }
                if (Schema::hasColumn('users', 'enforce_min_work_hours')) {
                    $table->dropColumn('enforce_min_work_hours');
                }
            });
        }
    }
};
