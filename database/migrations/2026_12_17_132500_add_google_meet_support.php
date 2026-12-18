<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_integrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('google_email')->nullable();
            $table->text('access_token');
            $table->text('refresh_token')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
        });

        Schema::table('lead_meetings', function (Blueprint $table) {
            if (! Schema::hasColumn('lead_meetings', 'provider')) {
                $table->string('provider', 30)->default('google_meet')->after('lead_id');
            }
            if (! Schema::hasColumn('lead_meetings', 'google_event_id')) {
                $table->string('google_event_id', 255)->nullable()->after('room_name');
            }
            if (! Schema::hasColumn('lead_meetings', 'organizer_email')) {
                $table->string('organizer_email', 255)->nullable()->after('google_event_id');
            }
            if (! Schema::hasColumn('lead_meetings', 'client_email')) {
                $table->string('client_email', 255)->nullable()->after('organizer_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lead_meetings', function (Blueprint $table) {
            $cols = array_filter(
                ['provider', 'google_event_id', 'organizer_email', 'client_email'],
                fn ($c) => Schema::hasColumn('lead_meetings', $c)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::dropIfExists('google_integrations');
    }
};
