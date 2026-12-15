<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_daily_closings', function (Blueprint $table) {
            $table->json('demo_completed')->nullable()->after('tomorrow_plans');
        });
    }

    public function down(): void
    {
        Schema::table('sales_daily_closings', function (Blueprint $table) {
            $table->dropColumn('demo_completed');
        });
    }
};
