<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ảnh đề, ảnh bài con làm và kết quả bố mẹ chấm (document/11-goc-cua-con.md mục 12).
     */
    public function up(): void
    {
        Schema::table('kid_homework', function (Blueprint $table) {
            $table->string('review', 10)->nullable()->after('done_at');
            $table->string('review_note', 300)->nullable()->after('review');
        });

        Schema::create('kid_homework_photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('kid_homework_id')->constrained('kid_homework')->cascadeOnDelete();
            $table->string('kind', 5);
            $table->string('path');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kid_homework_photos');
        Schema::table('kid_homework', fn (Blueprint $table) => $table->dropColumn(['review', 'review_note']));
    }
};
