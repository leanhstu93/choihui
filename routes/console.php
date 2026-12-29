<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

/*
 * Cron trên server chạy `php artisan schedule:run` mỗi phút (document/02-kien-truc.md mục 9).
 */
Schedule::command('hui:send-due-reminders')
    ->dailyAt('07:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();

Schedule::command('family:send-reminders')
    ->dailyAt('07:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();

Schedule::command('holidays:remind-admin')
    ->mondays()
    ->at('08:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();

Schedule::command('transfer:prune')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('tasks:prune')
    ->dailyAt('03:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();

// Góc của con (document/11-goc-cua-con.md mục 10): nhắc soạn cặp buổi tối, báo cáo tối chủ nhật.
Schedule::command('kids:send-evening-bag')
    ->dailyAt('19:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();

Schedule::command('kids:send-weekly-report')
    ->sundays()
    ->at('20:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping();
