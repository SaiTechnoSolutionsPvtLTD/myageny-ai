<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_task_statuses', function (Blueprint $table) {
            $table->foreignId('production_initiation_id')
                ->nullable()
                ->after('company_id')
                ->constrained('production_initiations')
                ->cascadeOnDelete();

            $table->unique(
                ['company_id', 'production_initiation_id', 'slug'],
                'prod_task_statuses_scope_slug_uq'
            );
            $table->index(
                ['company_id', 'production_initiation_id', 'sort_order'],
                'prod_task_statuses_scope_sort_idx'
            );
        });

        Schema::table('production_task_statuses', function (Blueprint $table) {
            $table->dropUnique('prod_task_statuses_company_slug_uq');
            $table->dropIndex('prod_task_statuses_company_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('production_task_statuses', function (Blueprint $table) {
            $table->unique(['company_id', 'slug'], 'prod_task_statuses_company_slug_uq');
            $table->index(['company_id', 'sort_order'], 'prod_task_statuses_company_sort_idx');
        });

        Schema::table('production_task_statuses', function (Blueprint $table) {
            $table->dropUnique('prod_task_statuses_scope_slug_uq');
            $table->dropIndex('prod_task_statuses_scope_sort_idx');
            $table->dropConstrainedForeignId('production_initiation_id');
        });
    }
};
