<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('support_tickets', 'production_initiation_id')) {
                $table->unsignedBigInteger('production_initiation_id')
                    ->nullable()
                    ->after('account_support_subcategory_id');
                $table->index('production_initiation_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('support_tickets', 'production_initiation_id')) {
                $table->dropIndex(['production_initiation_id']);
                $table->dropColumn('production_initiation_id');
            }
        });
    }
};
