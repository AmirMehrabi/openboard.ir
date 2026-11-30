<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('moderator')->default(false);
        });

        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 8)->index();
            $table->string('title', 200);
            $table->text('url')->nullable();
            $table->string('url_key', 64)->nullable()->unique();
            $table->text('body')->nullable();
            $table->integer('score')->default(0);
            $table->double('ranking_score')->default(0)->index();
            $table->unsignedInteger('ranking_penalty')->default(0);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamp('last_activity_at')->index();
            $table->timestamps();
            $table->index(['hidden_at', 'created_at', 'id']);
        });

        Schema::create('comments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->integer('score')->default(0);
            $table->timestamp('hidden_at')->nullable();
            $table->timestamps();
            $table->unique(['submission_id', 'id']);
            $table->foreign(['submission_id', 'parent_id'])->references(['submission_id', 'id'])->on('comments')->cascadeOnDelete();
            $table->index(['submission_id', 'parent_id', 'created_at']);
        });

        foreach (['submission', 'comment'] as $target) {
            Schema::create($target.'_votes', function (Blueprint $table) use ($target): void {
                $table->foreignId($target.'_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->smallInteger('value');
                $table->boolean('valid')->default(true);
                $table->timestamps();
                $table->primary([$target.'_id', 'user_id']);
                $table->index('user_id');
            });
        }

        Schema::create('bookmarks', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->primary(['user_id', 'submission_id']);
        });
    }

    public function down(): void
    {
        foreach (['bookmarks', 'comment_votes', 'submission_votes', 'comments', 'submissions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('moderator'));
    }
};
