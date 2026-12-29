<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Góc của con giai đoạn 2: môn học, thời khóa biểu, bài tập, nhận xét của cô (document/11-goc-cua-con.md mục 10).
     */
    public function up(): void
    {
        Schema::table('kid_profiles', function (Blueprint $table) {
            $table->boolean('evening_reminder')->default(true)->after('play_minutes_per_day');
            $table->boolean('weekly_report')->default(true)->after('evening_reminder');
            $table->date('school_break_until')->nullable()->after('weekly_report');
            $table->date('evening_reminded_on')->nullable()->after('school_break_until');
            $table->date('weekly_reported_on')->nullable()->after('evening_reminded_on');
        });

        Schema::table('kid_practice_sessions', function (Blueprint $table) {
            $table->string('subject', 20)->default('toan')->after('kid_profile_id');
        });

        Schema::create('kid_timetable_days', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->unsignedTinyInteger('weekday');
            $table->json('morning');
            $table->json('afternoon');
            $table->string('bring', 200)->nullable();
            $table->timestamps();

            $table->unique(['kid_profile_id', 'weekday']);
        });

        Schema::create('kid_homework', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->string('title', 200);
            $table->date('due_on');
            $table->dateTime('done_at')->nullable();
            $table->timestamps();

            $table->index(['kid_profile_id', 'due_on']);
        });

        Schema::create('kid_teacher_notes', function (Blueprint $table) {
            $this->kidColumns($table);
            $table->date('noted_on');
            $table->string('kind', 20);
            $table->string('content', 1000);
            $table->timestamps();

            $table->index(['kid_profile_id', 'noted_on']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kid_timetable_days ADD CONSTRAINT kid_timetable_days_weekday_check CHECK (weekday BETWEEN 1 AND 7)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kid_teacher_notes');
        Schema::dropIfExists('kid_homework');
        Schema::dropIfExists('kid_timetable_days');
        Schema::table('kid_practice_sessions', fn (Blueprint $table) => $table->dropColumn('subject'));
        Schema::table('kid_profiles', fn (Blueprint $table) => $table->dropColumn(['evening_reminder', 'weekly_report', 'school_break_until', 'evening_reminded_on', 'weekly_reported_on']));
    }

    private function kidColumns(Blueprint $table): void
    {
        $table->ulid('id')->primary();
        $table->foreignId('user_id')->constrained()->cascadeOnDelete();
        $table->foreignUlid('kid_profile_id')->constrained()->cascadeOnDelete();
    }
};
