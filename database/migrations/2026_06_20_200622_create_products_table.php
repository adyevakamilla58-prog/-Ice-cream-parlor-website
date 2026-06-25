<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('weight')->nullable();
            $table->string('flavor', 100)->nullable();
            $table->enum('format', ['scoops', 'dessert', 'drink']);
            $table->string('image')->nullable();
            $table->boolean('is_new')->default(false);
            $table->boolean('is_promo')->default(false);
            $table->integer('max_order_quantity')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
            $table->index('is_promo');
            $table->index('is_new');
            $table->index('format');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
