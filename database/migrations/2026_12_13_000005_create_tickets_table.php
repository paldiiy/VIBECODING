<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('priority', 20)->default('sedang');
            $table->string('status', 20)->default('open');
            $table->unsignedInteger('version')->default(1);

            $table->dateTime('response_due_at')->nullable();
            $table->dateTime('resolution_due_at')->nullable();
            $table->dateTime('responded_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('reopened_at')->nullable();

            $table->string('resolution_type', 20)->nullable(); // repaired | rejected
            $table->text('resolution_note')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('review')->nullable();

            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index('assignee_id');
            $table->index('resolution_due_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
