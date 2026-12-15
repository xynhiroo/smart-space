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
            $table->string('sumber', 20)->default('seed')->after('shift');
        });

        Schema::create('schedule_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->nullable()->constrained('schedules')->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('aksi', 20);
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('admin_accounts')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_changes');

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('sumber');
        });
    }
};
