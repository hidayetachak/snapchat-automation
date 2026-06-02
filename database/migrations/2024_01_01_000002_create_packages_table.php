<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('lens_limit');          // Monthly lens upload limit
            $table->integer('duration_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->string('color')->default('#6366f1'); // UI accent color
            $table->json('features')->nullable();        // Array of feature strings
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};