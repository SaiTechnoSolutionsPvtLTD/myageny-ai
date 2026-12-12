<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_task_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('slug', 64);
            $table->string('name', 100);
            $table->string('color', 20)->default('#ea580c');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_default')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'slug'], 'prod_task_statuses_company_slug_uq');
            $table->index(['company_id', 'sort_order'], 'prod_task_statuses_company_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_task_statuses');
    }
};
