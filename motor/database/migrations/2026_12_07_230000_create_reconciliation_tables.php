<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reconciliation_proposals', function (Blueprint $table) {
            $table->id();
            // One proposal per legacy item.
            $table->string('item_code', 50)->unique();
            $table->string('item_description', 200);
            $table->string('item_category', 50);
            $table->integer('legacy_stock');
            // Store (WooCommerce) id; null when no product corresponds.
            $table->unsignedBigInteger('product_woo_id')->nullable();
            $table->string('product_name', 200)->nullable();
            // sku | ai
            $table->string('method', 10);
            $table->decimal('confidence', 4, 3);
            $table->text('justification');
            // pendiente | aplicada | rechazada
            $table->string('status', 20)->index();
            // Stock the product had before applying, to be able to revert.
            $table->integer('previous_stock')->nullable();
            // Who took the last decision (null: the engine) and when.
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        // History: every decision keeps who and when (brief 4.2.7).
        Schema::create('reconciliation_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proposal_id')->constrained('reconciliation_proposals')->cascadeOnDelete();
            $table->string('action', 20);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('decided_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reconciliation_decisions');
        Schema::dropIfExists('reconciliation_proposals');
    }
};
