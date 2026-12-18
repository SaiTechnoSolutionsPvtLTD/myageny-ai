<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_daily_closings', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_daily_closings', 'scheduled_meetings_count')) {
                $table->unsignedInteger('scheduled_meetings_count')->default(0)->after('quotations_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_daily_closings', function (Blueprint $table) {
            if (Schema::hasColumn('sales_daily_closings', 'scheduled_meetings_count')) {
                $table->dropColumn('scheduled_meetings_count');
            }
        });
    }
};
