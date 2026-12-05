<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wp_work_instruction_executions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('work_instruction_id')->constrained('wp_work_instructions')->restrictOnDelete();
            $table->string('work_instruction_version');
            $table->foreignId('executed_by');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->string('status');
            $table->json('prerequisite_checks')->nullable();
            $table->json('responses')->nullable();
            $table->text('signoff_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wp_work_instruction_executions');
    }
};
