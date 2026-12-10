<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per milestone in a shipment's timeline — matches the
 * website's ShipmentTimeline component and the Flutter
 * ShipmentTimelineView widget exactly (label, location, timestamp,
 * completed).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('location')->nullable();
            $table->string('event_time')->nullable();
            $table->boolean('completed')->default(false);
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_tracking_events');
    }
};