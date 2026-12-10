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
    Schema::create('shipment_addresses', function (Blueprint $table) {
        $table->id();

        $table->foreignId('contact_id')
            ->constrained('shipment_contacts')
            ->restrictOnDelete();
        $table->string('address_label')->nullable();
        $table->text('address');
        $table->string('city', 120);
        $table->string('state', 120)->nullable();
        $table->string('pincode', 10);
        $table->string('landmark')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_contact_addresses');
    }
};
