
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_verifications', function (Blueprint $table) {
            $table->id();

            // mobile, email, or future verification channels
            $table->string('type', 30);

            // Mobile number or email address
            $table->string('data', 255);

            // login, booking, registration, etc.
            $table->string('purpose', 50);

            // Optional related record, e.g. shipment
            $table->unsignedBigInteger('reference_id')->nullable();

            // Store a hashed OTP, never plaintext
            $table->string('otp');

            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();

            $table->unsignedTinyInteger('attempts')->default(0);

            $table->timestamps();

            $table->index(['type', 'data', 'purpose']);
            $table->index(['purpose', 'reference_id']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_verifications');
    }
};
