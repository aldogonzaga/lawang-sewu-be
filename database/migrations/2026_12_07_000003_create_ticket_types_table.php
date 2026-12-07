<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('ribbon_label')->default('REGULAR');
            $table->string('subtitle')->nullable();
            $table->text('short_desc')->nullable();
            $table->text('full_desc')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->boolean('active')->default(true);
            $table->string('image_pos')->default('center');
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};

