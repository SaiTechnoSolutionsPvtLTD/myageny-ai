<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_meetings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('room_name', 150)->unique();
            $table->string('meeting_url', 500);
            $table->dateTime('scheduled_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(30);
            $table->string('status', 30)->default('scheduled');
            $table->text('agenda')->nullable();
            $table->text('meeting_notes')->nullable();
            $table->date('next_follow_up_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_meetings');
    }
};
