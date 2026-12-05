<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wp_prerequisites', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('category');
            $table->string('work_function')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('visual_reference')->nullable();
            $table->boolean('is_blocking_default')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wp_prerequisites');
    }
};
