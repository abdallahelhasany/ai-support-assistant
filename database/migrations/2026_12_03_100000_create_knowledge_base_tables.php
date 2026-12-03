<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 60);
            $table->text('body');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('article_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('content');
            $table->json('embedding');
            $table->string('embedding_model', 100);
            $table->timestamps();

            $table->unique(['article_id', 'position']);
            $table->index('embedding_model');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_chunks');
        Schema::dropIfExists('articles');
    }
};
