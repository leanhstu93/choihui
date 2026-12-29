<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Đề bố mẹ nhập và các lần con làm (document/11-goc-cua-con.md mục 13).
     */
    public function up(): void
    {
        Schema::create('kid_tests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('kid_profile_id')->constrained()->cascadeOnDelete();
            $table->string('title', 100);
            $table->string('subject', 20);
            $table->json('questions');
            $table->timestamps();
        });

        Schema::create('kid_test_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('kid_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('kid_test_id')->constrained()->cascadeOnDelete();
            $table->boolean('only_missed')->default(false);
            $table->json('questions');
            $table->json('answers');
            $table->unsignedTinyInteger('correct')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();

            $table->index(['kid_profile_id', 'finished_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kid_test_attempts');
        Schema::dropIfExists('kid_tests');
    }
};
