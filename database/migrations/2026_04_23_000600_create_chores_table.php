<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('chores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chore_template_id')->nullable()->constrained('chore_templates')->nullOnDelete();
            $table->string('title', 120);
            $table->integer('points');
            $table->foreignId('assigned_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('due_at')->index();
            $table->timestamp('completed_at')->nullable()->index();
            $table->foreignId('completed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Idempotency key for daily generation.
            $table->unique(['chore_template_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chores');
    }
};
