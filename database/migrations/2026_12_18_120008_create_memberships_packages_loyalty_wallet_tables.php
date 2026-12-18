<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->enum('duration_type', ['monthly', 'quarterly', 'annual', 'vip'])->default('monthly');
            $table->integer('duration_days')->default(30);
            $table->decimal('price', 12, 2);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->json('benefits')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('membership_id')->constrained('memberships')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('price_paid', 12, 2);
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->timestamps();
        });

        Schema::create('session_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->integer('total_sessions');
            $table->decimal('price', 12, 2);
            $table->integer('validity_days')->default(90);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('package_id')->constrained('session_packages')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->date('purchase_date');
            $table->date('expiry_date');
            $table->integer('total_sessions');
            $table->integer('remaining_sessions');
            $table->decimal('price_paid', 12, 2);
            $table->enum('status', ['active', 'exhausted', 'expired'])->default('active');
            $table->timestamps();
        });

        Schema::create('package_session_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_package_id')->constrained('customer_packages')->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->integer('sessions_used')->default(1);
            $table->dateTime('used_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->enum('type', ['earned', 'redeemed', 'referral', 'birthday', 'promotional', 'expired']);
            $table->integer('points');
            $table->integer('balance_after');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->enum('type', ['recharge', 'payment', 'refund', 'reward']);
            $table->decimal('amount', 12, 2);
            $table->decimal('balance_after', 12, 2);
            $table->string('payment_method', 30)->nullable();
            $table->string('reference')->nullable();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('package_session_usages');
        Schema::dropIfExists('customer_packages');
        Schema::dropIfExists('session_packages');
        Schema::dropIfExists('customer_memberships');
        Schema::dropIfExists('memberships');
    }
};
