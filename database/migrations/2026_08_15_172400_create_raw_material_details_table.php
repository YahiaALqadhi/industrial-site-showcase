<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('raw_material_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->unique()
                ->constrained('products')
                ->cascadeOnDelete();

            // Basic chemical information
            $table->string('item_name')->nullable();
            $table->string('chemical_name')->nullable();

            // Optional chemical identifiers/details
            $table->string('molecular_weight')->nullable();
            $table->string('molecular_formula')->nullable();
            $table->string('einecs')->nullable();

            // Flexible product information
            $table->json('parameters')->nullable();
            $table->json('key_properties')->nullable();
            $table->json('specifications')->nullable();
            $table->json('applications')->nullable();

            // Additional handling information
            $table->longText('storage_handling')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('raw_material_details');
    }
};