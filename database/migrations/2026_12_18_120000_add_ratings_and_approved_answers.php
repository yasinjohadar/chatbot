<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student ratings (WhatsApp reactions) + staff review on bot runs, the link from each bot
 * message to its run, and the team's approved answers the bot follows for similar questions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_bot_runs', function (Blueprint $table) {
            $table->string('student_rating', 8)->nullable()->after('error'); // up | down
            $table->timestamp('student_rated_at')->nullable()->after('student_rating');
            $table->json('approved_answer_ids')->nullable()->after('student_rated_at');
            $table->timestamp('reviewed_at')->nullable()->after('approved_answer_ids');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            $table->string('review_action', 16)->nullable()->after('reviewed_by'); // corrected | ok | dismissed

            $table->index(['student_rating', 'created_at']);
            $table->index('reviewed_at');
        });

        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->foreignId('bot_run_id')->nullable()->after('source')->constrained('whatsapp_bot_runs')->nullOnDelete();
        });

        Schema::create('bot_approved_answers', function (Blueprint $table) {
            $table->id();
            $table->text('question');
            $table->longText('answer');
            $table->string('audience', 16)->default('both'); // customer | technical | both
            $table->boolean('is_active')->default(true);
            $table->json('embedding')->nullable();
            $table->string('embedding_model', 191)->nullable();
            $table->foreignId('source_run_id')->nullable()->constrained('whatsapp_bot_runs')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'audience']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_approved_answers');
        Schema::table('whatsapp_messages', fn (Blueprint $table) => $table->dropConstrainedForeignId('bot_run_id'));
        Schema::table('whatsapp_bot_runs', function (Blueprint $table) {
            $table->dropIndex(['student_rating', 'created_at']);
            $table->dropIndex(['reviewed_at']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['student_rating', 'student_rated_at', 'approved_answer_ids', 'reviewed_at', 'review_action']);
        });
    }
};
