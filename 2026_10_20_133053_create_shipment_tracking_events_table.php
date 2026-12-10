<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_tracking_events', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('shipment_id')->index();

            $table->string('label', 255);

            $table->string('location', 255)->nullable();

            $table->string('event_time', 255)->nullable();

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