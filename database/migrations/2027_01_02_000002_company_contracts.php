<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Vehicles given to companies on contract: daily attendance (log sheet), monthly GST bill and money due from the company. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('gstin', 15)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('state', 60);
            $table->string('contact_name', 100)->nullable();
            $table->string('phone', 15)->nullable();
            $table->string('email', 150)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'name']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_company_id')->constrained('client_companies')->restrictOnDelete();
            $table->string('work_order_no', 60)->nullable();
            $table->string('site', 120)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('gst_mode', 10)->default('charge');   // charge | reverse | none
            $table->decimal('gst_percent', 5, 2)->default(18);
            $table->decimal('tds_percent', 5, 2)->default(0);
            $table->string('sac', 8)->default('996601');
            $table->unsignedSmallInteger('payment_days')->default(30);
            $table->string('notes', 500)->nullable();
            $table->string('status', 10)->default('active');      // active | closed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
        });

        Schema::create('contract_vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->string('rate_type', 10);                      // monthly | day | hour | km | ton | trip
            $table->decimal('rate', 12, 2);
            $table->string('meter_unit', 5)->default('none');     // hour | km | none
            $table->decimal('included_units', 10, 2)->default(0); // monthly: free units; other rates: minimum billed units per month
            $table->decimal('extra_rate', 12, 2)->default(0);     // monthly only
            $table->boolean('idle_paid')->default(true);
            $table->date('starts_on')->nullable();                // null = contract dates
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'vehicle_id']);
            $table->index('driver_id');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->nullable()->change();
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('contract_id')->nullable()->after('booking_id')->constrained('contracts')->restrictOnDelete();
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->date('due_on')->nullable();
            $table->boolean('reverse_charge')->default(false);
        });
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
        });

        Schema::create('vehicle_day_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('contract_vehicle_id')->constrained('contract_vehicles')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->nullOnDelete();
            $table->date('log_date');
            $table->string('status', 10);                         // worked | idle | breakdown
            $table->decimal('meter_start', 10, 1)->nullable();
            $table->decimal('meter_end', 10, 1)->nullable();
            $table->decimal('quantity', 10, 2)->nullable();       // tons or trips
            $table->string('remarks', 200)->nullable();
            $table->string('photo_path', 255)->nullable();        // signed log sheet, private disk
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['contract_vehicle_id', 'log_date']);
            $table->index(['tenant_id', 'log_date']);
        });

        Schema::create('contract_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('contract_id')->constrained('contracts')->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->string('kind', 10);                           // receipt | tds | deduction
            $table->decimal('amount', 12, 2);                     // negative = undo of another row
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('contract_payments')->restrictOnDelete();
            $table->string('method', 20)->nullable();
            $table->string('reference', 100)->nullable();
            $table->date('paid_on');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'paid_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_payments');
        Schema::dropIfExists('vehicle_day_logs');
        Schema::table('invoice_items', fn (Blueprint $table) => $table->dropConstrainedForeignId('vehicle_id'));
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contract_id');
            $table->dropColumn(['period_from', 'period_to', 'due_on', 'reverse_charge']);
        });
        Schema::dropIfExists('contract_vehicles');
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('client_companies');
    }
};
