<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->restrictOnDelete();
        });

        Schema::table('occupancy_logs', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->restrictOnDelete();
        });

        Schema::table('classification_results', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropForeign(['schedule_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->restrictOnDelete();
            $table->foreign('schedule_id')->references('id')->on('schedules')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('classification_results', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->dropForeign(['schedule_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
            $table->foreign('schedule_id')->references('id')->on('schedules')->cascadeOnDelete();
        });

        Schema::table('occupancy_logs', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['room_id']);
            $table->foreign('room_id')->references('id')->on('rooms')->cascadeOnDelete();
        });
    }
};
