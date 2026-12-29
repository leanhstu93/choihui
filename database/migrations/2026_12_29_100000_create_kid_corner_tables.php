<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Góc của con giai đoạn 3: thú nuôi, tủ sách, nhật ký vẽ (document/11-goc-cua-con.md mục 11).
     */
    public function up(): void
    {
        Schema::create('kid_pets', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('species', 20);
            $table->string('name', 30);
            $table->unsignedInteger('meals')->default(0);
            $table->dateTime('adopted_at');
            $table->timestamps();

            $table->unique('kid_profile_id');
        });

        Schema::create('kid_books', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('title', 100);
            $table->string('story_key', 30)->nullable();
            $table->date('read_on')->nullable();
            $table->string('feeling', 20)->nullable();
            $table->timestamps();

            $table->unique(['kid_profile_id', 'story_key']);
        });

        Schema::create('kid_drawings', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('client_key', 40);
            $table->date('drawn_on');
            $table->string('mood', 20);
            $table->json('strokes');
            $table->timestamps();

            $table->unique(['kid_profile_id', 'client_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kid_drawings');
        Schema::dropIfExists('kid_books');
        Schema::dropIfExists('kid_pets');
    }

    private function kidColumns(Blueprint $table): void
    {
        $table->ulid('id')->primary();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignUlid('kid_profile_id')->constrained()->cascadeOnDelete();
    }
};
