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
        Schema::create('dailyaggregates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->timestamp('date');
            $table->decimal('avg_voltage', 8, 2);
            $table->decimal('min_voltage', 8, 2);
            $table->decimal('max_voltage', 8, 2);
            $table->decimal('current', 8, 2);
            $table->decimal('avg_temperature', 5, 2);
            $table->decimal('min_temperature', 5, 2);
            $table->decimal('max_temperature', 5, 2);
            $table->decimal('avg_power_output', 10, 4);
            $table->decimal('total_power_output', 10, 4);
            $table->decimal('reading_count', 10, 4);
            $table->decimal('uptime_percentage', 10, 4);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dailyaggregates');
    }
};
