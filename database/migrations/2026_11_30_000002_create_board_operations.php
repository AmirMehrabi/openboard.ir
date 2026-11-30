<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->unique('name');
            $table->timestamp('suspended_until')->nullable();
            $table->text('bio')->nullable();
            $table->text('moderator_secret')->nullable();
        });
        Schema::table('submissions', fn (Blueprint $table) => $table->timestamp('locked_at')->nullable());
        Schema::create('board_notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');
            $table->index(['user_id', 'read_at', 'id']);
        });
        Schema::create('board_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('target_key', 64);
            $table->string('reason', 40);
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('created_at');
            $table->unique(['user_id', 'target_key']);
            $table->index(['resolved_at', 'id']);
        });
        Schema::create('board_moderation_log', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('report_id')->constrained('board_reports')->restrictOnDelete();
            $table->string('action', 16);
            $table->text('reason');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['board_moderation_log', 'board_reports', 'board_notifications'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('submissions', fn (Blueprint $table) => $table->dropColumn('locked_at'));
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['name']);
            $table->dropColumn(['suspended_until', 'bio', 'moderator_secret']);
        });
    }
};
