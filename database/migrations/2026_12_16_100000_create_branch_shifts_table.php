<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_shifts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('branch_id')->index();
            $table->string('shift_name')->nullable();
            $table->time('shift_start_time')->default('09:30:00');
            $table->time('shift_end_time')->default('18:30:00');
            $table->time('tag_time')->default('09:40:00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'branch_id'], 'branch_shifts_company_branch_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_shifts');
    }
};
