<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. The columns are nullable because older requests and schedules created by an admin do not have them.
     */
    public function up(): void
    {
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('participant_count')->nullable();
            $table->json('participant_origins')->nullable();
            $table->json('room_setups')->nullable();
            $table->string('notes', 1000)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->dropColumn(['participant_count', 'participant_origins', 'room_setups', 'notes']);
        });
    }
};
