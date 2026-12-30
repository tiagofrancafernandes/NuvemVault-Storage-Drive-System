<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration {
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_pt');
            $table->string('name_en');
            $table->text('description_pt')->nullable();
            $table->text('description_en')->nullable();
            $table->unsignedBigInteger('storage_bytes');
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->string('currency', 3)->default('BRL');
            $table->unsignedInteger('max_teams')->nullable();
            $table->unsignedInteger('max_team_members')->nullable();
            $table->json('features_pt')->nullable();
            $table->json('features_en')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->string('payment_reference')->nullable();
            $table->foreignId('granted_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('lifetime_storage_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('bytes_added');
            $table->unsignedInteger('unit_price_cents')->default(0);
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedInteger('total_price_cents')->default(0);
            $table->string('currency', 3)->default('BRL');
            $table->string('source', 30)->default('checkout');
            $table->string('payment_reference')->nullable();
            $table->foreignId('granted_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lifetime_storage_purchases');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
