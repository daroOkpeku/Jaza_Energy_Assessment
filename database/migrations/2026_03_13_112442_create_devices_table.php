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
        //         id, device_uid, name, location_id, device_type (hub | sensor | meter), 
        // status (online | offline | maintenance), last_seen_at, metadata (JSON), 
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_uid');
            $table->string('name');
            $table->foreignId('location_id')->constrained()->onDelete('cascade');
            $table->enum('device_type', ['hub', 'sensor', 'meter'])->nullable();
            $table->enum('status', ['online', 'offline', 'maintenance'])->nullable();
            $table->timestamp('last_seen_at');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
