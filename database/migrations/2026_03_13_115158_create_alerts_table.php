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
        //         id, device_id, alert_type (high_temp | low_battery | offline | anomaly), 
        // severity (info | warning | critical), message, acknowledged_at, 
        // acknowledged_by, created_at 
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->enum('alert_type', ['high_temp', 'low_battery', 'offline', 'anomaly'])->nullable();
            $table->enum('severity', ['info', 'warning', 'critical'])->nullable();
            $table->longText('message')->nullable();
            $table->timestamp('acknowledged_at');
            $table->string('acknowledged_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
