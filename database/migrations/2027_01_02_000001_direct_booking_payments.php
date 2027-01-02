<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Customers pay the taxi business directly: driver collections, cash held by drivers and "I have paid" from the customer page. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('collected_by_driver_id')->nullable()->after('recorded_by')->constrained('drivers')->nullOnDelete();
        });
        Schema::table('trips', function (Blueprint $table) {
            $table->dateTime('payment_skipped_at')->nullable()->after('completed_at');   // driver pressed "not received"
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dateTime('payment_claimed_at')->nullable();                           // customer pressed "I have paid"
            $table->decimal('payment_claim_amount', 12, 2)->nullable();
        });
        Schema::create('driver_cash_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('driver_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'driver_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_cash_deposits');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['payment_claimed_at', 'payment_claim_amount']));
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn('payment_skipped_at'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('collected_by_driver_id'));
    }
};
