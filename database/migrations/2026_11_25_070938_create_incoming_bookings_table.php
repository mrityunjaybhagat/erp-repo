<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_bookings', function (Blueprint $table) {
            $table->id();

            //$table->foreignId('company_id')->constrained()->cascadeOnDelete();

            // Consignor and Consignee
            $table->foreignId('consignor_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->foreignId('consignee_id')
                ->constrained('customers')
                ->restrictOnDelete();

            // Consignment information
            $table->string('consignment_no')->nullable()->unique();
            $table->date('date');
            $table->string('invoice_no')->nullable();
            $table->string('payment_type')->default('TO PAY');

            // Route
            $table->string('from_city');
            $table->string('to_city');

            // Article details
            $table->unsignedInteger('articles');
            $table->text('description')->nullable();

            $table->decimal('actual_weight', 10, 2);
            $table->decimal('rate', 12, 2);

            $table->decimal('value', 14, 2)->nullable();
            $table->decimal('chargeable_weight', 10, 2)->nullable();

            // Charges
            $table->decimal('freight', 12, 2)->default(0);
            $table->decimal('bilti_charge', 12, 2)->default(0);
            $table->decimal('insurance', 12, 2)->default(0);
            $table->decimal('pickup_charge', 12, 2)->default(0);
            $table->decimal('gst', 12, 2)->default(0);

            $table->string('gst_payable_by')->nullable();

            $table->decimal('grand_total', 14, 2)->default(0);

            // Other details
            $table->string('entered_by')->nullable();
            $table->boolean('owner_risk')->default(true);

            $table->timestamps();

            $table->index('date');
            $table->index('from_city');
            $table->index('to_city');
            
            $table->string('transport_by')->nullable();
            $table->decimal('commission_rate', 10, 2)->default(0);
            $table->decimal('commission_amount', 12, 2)->default(0);        
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_bookings');
    }
};