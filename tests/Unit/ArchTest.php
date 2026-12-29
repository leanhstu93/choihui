<?php

declare(strict_types=1);

/*
 * Quy tắc phụ thuộc giữa các tầng (document/02-kien-truc.md mục 4).
 */

arch('domain is framework-free')
    ->expect('App\Domain')
    ->not->toUse(['Illuminate', 'App\Models', 'App\Actions', 'App\Livewire', 'App\Http']);

arch('actions do not depend on the UI layer')
    ->expect('App\Actions')
    ->not->toUse(['App\Livewire', 'App\Http']);

arch('models do not depend on actions or the UI layer')
    ->expect('App\Models')
    ->not->toUse(['App\Actions', 'App\Livewire', 'App\Http']);

arch('enums are string-backed')
    ->expect('App\Enums')
    ->toBeStringBackedEnums();

arch('all source files declare strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch()->preset()->php();

arch()->preset()->security();

/*
 * Góc của con là module riêng (document/11-goc-cua-con.md K2). Ngoại lệ: sao lưu, thanh điều hướng.
 */
arch('the kids module does not use the other books')
    ->expect(['App\Domain\Kids', 'App\Actions\Kids', 'App\Queries\Kids', 'App\Models\Kids', 'App\Livewire\Kids', 'App\Http\Controllers\Kids', 'App\Http\Requests\Kids'])
    ->not->toUse([
        'App\Exceptions\HuiActionException', 'App\Domain\HuiCalculator', 'App\Domain\HuiSchedule', 'App\Domain\HostLedger',
        'App\Models\HuiGroup', 'App\Models\HuiRound', 'App\Models\CashEntry', 'App\Models\HostEntry', 'App\Models\GoldItem', 'App\Models\RepairItem', 'App\Models\Task',
        'App\Actions\Groups', 'App\Actions\Host', 'App\Actions\Rounds', 'App\Actions\Gold', 'App\Actions\Repairs', 'App\Actions\Tasks',
    ]);

arch('the other books do not use the kids module')
    ->expect(['App\Domain\Kids', 'App\Actions\Kids', 'App\Queries\Kids', 'App\Models\Kids', 'App\Livewire\Kids', 'App\Exceptions\KidsActionException'])
    ->toOnlyBeUsedIn([
        'App\Domain\Kids', 'App\Actions\Kids', 'App\Queries\Kids', 'App\Models\Kids', 'App\Livewire\Kids', 'App\Policies\Kids', 'App\Mail\Kids', 'App\Console\Commands\Kids', 'App\Http\Controllers\Kids', 'App\Http\Requests\Kids', 'App\Http\Middleware\Kids',
        'App\Actions\Backup\RestoreBackup', 'App\Queries\UserBackup', 'Database\Factories\Kids',
    ]);
