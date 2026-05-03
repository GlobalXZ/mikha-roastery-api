<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('stocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('quantity', 12, 3)->default(0);
            $table->string('unit', 20)->default('pcs');
            $table->decimal('low_stock_threshold', 12, 3)->default(5);
            $table->timestamps();
            $table->unique(['outlet_id', 'product_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('stocks'); }
};
