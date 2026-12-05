<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wp_work_instructions', function (Blueprint $table): void {
            $table->id();
            $table->string('document_id');
            $table->string('version')->default('1.0');
            $table->string('title');
            $table->string('work_function');
            $table->string('status')->default('draft');
            $table->string('parent_sop')->nullable();
            $table->date('effective_date')->nullable();
            $table->foreignId('author_id')->nullable();
            $table->foreignId('approver_id')->nullable();
            $table->json('metadata')->nullable();
            $table->json('form_schema')->nullable();
            $table->timestamps();
            $table->unique(['document_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wp_work_instructions');
    }
};
