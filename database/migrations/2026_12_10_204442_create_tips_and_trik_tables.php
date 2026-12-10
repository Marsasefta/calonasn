<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tips', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('exam_type', 20)->default('CPNS'); // CPNS, PPPK, Keduanya
            $table->string('category', 40); // TWK, TIU, TKP, PPPK, Strategi CAT
            $table->string('subcategory', 80)->nullable();
            $table->json('tags')->nullable();
            $table->string('difficulty', 30)->default('Dasar'); // Dasar, Menengah, HOTS
            $table->string('content_type', 40)->default('formula'); // formula, comparison, keyword_highlight, decision_tree, cheat_sheet, visual_pattern
            $table->text('key_takeaway'); // Inti trik (5-10 detik)
            $table->string('preview_summary', 255); // 1 kalimat manfaat untuk katalog & teaser
            $table->json('content_blocks')->nullable(); // example, comparison, visual_svg, etc.
            $table->text('applicability')->nullable(); // Syarat penggunaan
            $table->text('anti_trap')->nullable(); // Peringatan anti-jebakan
            $table->json('quick_challenge')->nullable(); // question, options, correct_option, feedback
            $table->unsignedSmallInteger('estimated_duration_seconds')->default(60);
            $table->string('access_level', 20)->default('premium'); // free, premium
            $table->string('status', 20)->default('draft'); // draft, in_review, published, archived
            $table->unsignedSmallInteger('exam_year')->nullable();
            $table->string('regulation_reference')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'category', 'access_level']);
        });

        Schema::create('user_tip_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tip_id')->constrained('tips')->cascadeOnDelete();
            $table->string('status', 30)->default('sedang_dipelajari'); // belum_mulai, sedang_dipelajari, selesai, dikuasai
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('mastered_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'tip_id']);
        });

        Schema::create('tip_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tip_id')->constrained('tips')->cascadeOnDelete();
            $table->string('selected_option', 100);
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['user_id', 'tip_id']);
        });

        Schema::create('tip_analytics_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tip_id')->nullable()->constrained('tips')->nullOnDelete();
            $table->string('event_name', 60);
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at');

            $table->index(['event_name', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tip_analytics_events');
        Schema::dropIfExists('tip_attempts');
        Schema::dropIfExists('user_tip_progress');
        Schema::dropIfExists('tips');
    }
};
