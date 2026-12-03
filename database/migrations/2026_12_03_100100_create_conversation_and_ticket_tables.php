<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('subject');
            $table->text('question');
            $table->char('question_hash', 64);
            $table->string('status', 16)->default('open');
            $table->boolean('escalated_from_assistant')->default(true);
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('retrieval')->nullable();
            $table->unsignedInteger('asked_count')->default(1);
            $table->foreignId('chat_session_id')->nullable()->constrained()->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['question_hash', 'status']);
            $table->index('status');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $table->string('role', 12);
            $table->text('body');
            $table->unsignedBigInteger('reply_to_id')->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->string('outcome', 16)->nullable();
            $table->foreignId('ticket_id')->nullable()->constrained()->nullOnDelete();
            $table->json('retrieval')->nullable();
            $table->string('answered_with', 100)->nullable();
            $table->timestamps();

            $table->index(['chat_session_id', 'id']);
            $table->index('reply_to_id');
        });

        Schema::create('answer_citations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('chunk_id')->nullable();
            $table->text('excerpt');
            $table->decimal('score', 5, 4);
            $table->timestamps();

            $table->index('article_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answer_citations');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('chat_sessions');
    }
};
