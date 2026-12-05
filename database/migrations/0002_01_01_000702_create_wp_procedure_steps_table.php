<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wp_procedure_steps', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('work_function')->nullable();
            $table->text('action');
            $table->text('key_points')->nullable();
            $table->string('visual_reference')->nullable();
            $table->string('input_type')->default('checkbox');
            $table->json('default_validation')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wp_procedure_steps');
    }
};
