<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Góc của con (document/11-goc-cua-con.md mục 7).
     */
    public function up(): void
    {
        Schema::create('kid_profiles', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nickname', 30);
            $table->unsignedTinyInteger('grade')->default(2);
            $table->string('avatar', 20);
            $table->unsignedTinyInteger('play_minutes_per_day')->default(15);
            $table->timestamps();
        });

        Schema::create('kid_skills', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('skill', 20);
            $table->boolean('enabled');
            $table->timestamps();

            $table->unique(['kid_profile_id', 'skill']);
        });

        Schema::create('kid_practice_sessions', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->date('finished_on')->nullable();
            $table->unsignedTinyInteger('first_try_correct')->nullable();
            $table->timestamps();

            $table->index(['kid_profile_id', 'finished_on']);
        });

        Schema::create('kid_practice_questions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('kid_practice_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('skill', 20);
            $table->string('fact_key', 40);
            $table->boolean('is_review')->default(false);
            $table->string('first_answer', 30)->nullable();
            $table->string('second_answer', 30)->nullable();
            $table->boolean('first_correct')->nullable();
            $table->dateTime('answered_at')->nullable();
            $table->timestamps();

            $table->unique(['kid_practice_session_id', 'position']);
        });

        Schema::create('kid_review_items', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('skill', 20);
            $table->string('fact_key', 40);
            $table->unsignedTinyInteger('stage');
            $table->date('due_on');
            $table->timestamps();

            $table->unique(['kid_profile_id', 'fact_key']);
        });

        Schema::create('kid_star_entries', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->smallInteger('amount');
            $table->string('kind', 20);
            $table->string('source_key', 60);
            $table->string('note', 100)->nullable();
            $table->date('entry_on');
            $table->timestamps();

            $table->unique(['kid_profile_id', 'source_key']);
            $table->index(['kid_profile_id', 'entry_on']);
        });

        Schema::create('kid_rewards', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('title', 60);
            $table->string('icon', 20);
            $table->unsignedSmallInteger('cost');
            $table->dateTime('hidden_at')->nullable();
            $table->timestamps();
        });

        Schema::create('kid_reward_requests', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->foreignUlid('kid_reward_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 60);
            $table->unsignedSmallInteger('cost');
            $table->string('status', 10)->default('cho');
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('kid_play_days', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->date('played_on');
            $table->unsignedSmallInteger('seconds')->default(0);
            $table->dateTime('last_ping_at')->nullable();
            $table->timestamps();

            $table->unique(['kid_profile_id', 'played_on']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kid_profiles
                ADD CONSTRAINT kid_profiles_grade_check CHECK (grade BETWEEN 1 AND 5),
                ADD CONSTRAINT kid_profiles_play_minutes_check CHECK (play_minutes_per_day <= 60)');
            DB::statement('ALTER TABLE kid_review_items ADD CONSTRAINT kid_review_items_stage_check CHECK (stage BETWEEN 1 AND 3)');
            DB::statement('ALTER TABLE kid_star_entries ADD CONSTRAINT kid_star_entries_amount_check CHECK (amount <> 0)');
            DB::statement('ALTER TABLE kid_rewards ADD CONSTRAINT kid_rewards_cost_check CHECK (cost BETWEEN 1 AND 1000)');
            DB::statement('ALTER TABLE kid_reward_requests ADD CONSTRAINT kid_reward_requests_cost_check CHECK (cost BETWEEN 1 AND 1000)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['kid_play_days', 'kid_reward_requests', 'kid_rewards', 'kid_star_entries', 'kid_review_items', 'kid_practice_questions', 'kid_practice_sessions', 'kid_skills', 'kid_profiles'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function kidColumns(Blueprint $table): void
    {
        $table->ulid('id')->primary();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignUlid('kid_profile_id')->constrained()->cascadeOnDelete();
    }
};
