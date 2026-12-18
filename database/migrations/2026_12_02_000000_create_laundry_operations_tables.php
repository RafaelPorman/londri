<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('card_number', 30)->unique();
            $table->string('customer_name', 100);
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });

        Schema::create('wash_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('machine_number', 10);
            $table->decimal('weight_kg', 4, 1);
            $table->unsignedInteger('price')->default(10000);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('lost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('item_description', 255);
            $table->string('machine_number', 10);
            $table->date('found_date');
            $table->string('status', 20)->default('belum_diambil');
            $table->string('claimed_by', 100)->nullable();
            $table->timestamps();
            $table->index(['status', 'found_date']);
        });

        Schema::create('inventories', function (Blueprint $table) {
            $table->id();
            $table->string('item_name', 100)->unique();
            $table->string('category', 30);
            $table->unsignedInteger('stock')->default(0);
            $table->string('unit', 20);
            $table->unsignedInteger('min_stock')->default(0);
            $table->timestamps();
        });

        Schema::create('procurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('total_cost')->default(0);
            $table->date('procurement_date');
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
            $table->index(['status', 'procurement_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('procurements');
        Schema::dropIfExists('inventories');
        Schema::dropIfExists('lost_items');
        Schema::dropIfExists('wash_sessions');
        Schema::dropIfExists('members');
    }
};
