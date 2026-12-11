<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('headline')->nullable();
            $table->text('summary')->nullable();
            $table->string('location')->nullable();
            $table->json('links')->nullable();
            $table->json('data')->nullable();
            $table->longText('raw_cv_text')->nullable();
            $table->timestamps();
        });

        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('emphasis')->nullable();
            $table->timestamps();
        });

        Schema::create('sources', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('name')->nullable();
            $table->json('config')->nullable();
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_fetched_at')->nullable();
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->nullable()->constrained('sources')->nullOnDelete();
            $table->string('external_id')->nullable();
            $table->string('title');
            $table->string('company')->nullable();
            $table->string('location_text')->nullable();
            $table->string('remote_type')->nullable();
            $table->string('eligibility')->default('unknown');
            $table->string('salary_text')->nullable();
            $table->longText('description')->nullable();
            $table->text('url')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->string('hash')->unique();
            $table->string('status')->default('new');
            $table->timestamps();

            $table->index('status');
            $table->index('eligibility');
            $table->index('posted_at');
        });

        Schema::create('job_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->decimal('local_score', 4, 2)->nullable();
            $table->unsignedTinyInteger('ai_score')->nullable();
            $table->json('matched')->nullable();
            $table->json('missing')->nullable();
            $table->json('reasons')->nullable();
            $table->foreignId('persona_id')->nullable()->constrained('personas')->nullOnDelete();
            $table->timestamp('scored_at')->nullable();
            $table->timestamps();
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('persona_id')->nullable()->constrained('personas')->nullOnDelete();
            $table->json('cv_json')->nullable();
            $table->string('cv_path')->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('cover_letter_path')->nullable();
            $table->string('status')->default('saved');
            $table->date('applied_at')->nullable();
            $table->date('follow_up_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('follow_up_at');
        });

        Schema::create('filters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->json('include_keywords')->nullable();
            $table->json('exclude_keywords')->nullable();
            $table->boolean('remote_only')->default(false);
            $table->string('eligibility_required')->nullable();
            $table->unsignedTinyInteger('min_local_score')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_runs', function (Blueprint $table) {
            $table->id();
            $table->string('task');
            $table->string('provider')->default('manual');
            $table->string('model')->nullable();
            $table->longText('prompt')->nullable();
            $table->longText('system_prompt')->nullable();
            $table->longText('user_prompt')->nullable();
            $table->longText('response')->nullable();
            $table->string('status')->default('pending');
            $table->json('context')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['status', 'task']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('ai_runs');
        Schema::dropIfExists('filters');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('job_scores');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('sources');
        Schema::dropIfExists('personas');
        Schema::dropIfExists('profiles');
    }
};
