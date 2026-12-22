<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Existing schedules were created by an admin, so they default to approved.
     */
    public function up(): void
    {
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->string('status', 20)->default('approved')->index();
            $table->string('requester_name', 100)->nullable();
            $table->string('requester_phone', 20)->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->datetime('reviewed_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'requester_name', 'requester_phone', 'rejection_reason', 'reviewed_at']);
        });
    }
};
