<?php

declare(strict_types=1);

namespace App\Livewire\Settings;

use App\Actions\Account\ChangeRole;
use App\Actions\Backup\RestoreBackup;
use App\Enums\UserRole;
use App\Exceptions\HuiActionException;
use App\Http\Middleware\EnsurePinUnlocked;
use App\Livewire\Actions\Logout;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Cài đặt: số ngày nhắc trước hạn (FR-09), mã PIN khóa màn hình (FR-13), sao lưu / khôi phục (FR-11).
 */
#[Layout('layouts.app')]
#[Title('Cài đặt')]
class SettingsPage extends Component
{
    use WithFileUploads;

    public int $reminderDaysBefore = 3;

    /** Gửi việc quá hạn / hôm nay trong email 07:00 (document/10-viec-can-lam.md V14). */
    public bool $tasksInMorningEmail = true;

    public string $currentPin = '';

    public string $newPin = '';

    public string $newPinConfirmation = '';

    /** @var TemporaryUploadedFile|null */
    public $backupFile = null;

    public bool $confirmRestore = false;

    public function mount(): void
    {
        $this->reminderDaysBefore = $this->user()->reminder_days_before;
        $this->tasksInMorningEmail = $this->user()->tasks_in_morning_email ?? true;
    }

    public function updatedTasksInMorningEmail(bool $value): void
    {
        $this->user()->forceFill(['tasks_in_morning_email' => $value])->save();
        session()->flash('status', $value ? 'Sẽ gửi việc cần làm trong email 07:00 mỗi sáng.' : 'Đã tắt việc cần làm trong email buổi sáng.');
    }

    public function saveReminder(): void
    {
        $validated = $this->validate(
            ['reminderDaysBefore' => ['required', 'integer', 'min:0', 'max:30']],
            attributes: ['reminderDaysBefore' => 'số ngày nhắc trước'],
        );

        $this->user()->update(['reminder_days_before' => $validated['reminderDaysBefore']]);
        session()->flash('status', 'Đã lưu cài đặt nhắc hạn.');
    }

    public function savePin(): void
    {
        $user = $this->user();

        $this->validate([
            'currentPin' => $user->pin_hash === null ? ['nullable'] : ['required', 'string'],
            'newPin' => ['required', 'digits_between:4,6', 'same:newPinConfirmation'],
        ], [
            'newPin.digits_between' => 'Mã PIN gồm 4 đến 6 chữ số.',
            'newPin.same' => 'Hai lần nhập mã PIN không khớp.',
        ], ['currentPin' => 'mã PIN hiện tại', 'newPin' => 'mã PIN mới']);

        if (! $this->currentPinMatches($user)) {
            return;
        }

        $user->forceFill(['pin_hash' => $this->newPin])->save();
        EnsurePinUnlocked::markUnlocked();
        $this->reset(['currentPin', 'newPin', 'newPinConfirmation']);
        session()->flash('status', 'Đã lưu mã PIN.');
    }

    public function removePin(): void
    {
        $user = $this->user();

        if ($user->pin_hash === null || ! $this->currentPinMatches($user)) {
            return;
        }

        $user->forceFill(['pin_hash' => null])->save();
        $this->reset(['currentPin', 'newPin', 'newPinConfirmation']);
        session()->flash('status', 'Đã tắt khóa PIN.');
    }

    public function restoreBackup(RestoreBackup $restoreBackup): void
    {
        // Sao lưu dữ liệu chủ hụi làm ở đợt sau (CH-14).
        abort_if($this->user()->isHost(), 404);

        $this->validate([
            'backupFile' => ['required', 'file', 'max:10240'],
            'confirmRestore' => ['accepted'],
        ], [
            'backupFile.required' => 'Vui lòng chọn file sao lưu.',
            'confirmRestore.accepted' => 'Vui lòng xác nhận thay thế dữ liệu hiện tại.',
        ], ['backupFile' => 'file sao lưu']);

        $data = json_decode((string) $this->backupFile->get(), true);

        if (! is_array($data)) {
            $this->addError('backupFile', 'File không phải file sao lưu JSON của '.config('app.name').'.');

            return;
        }

        try {
            $stats = $restoreBackup->handle($this->user(), $data);
        } catch (HuiActionException $exception) {
            $this->addError('backupFile', $exception->getMessage());

            return;
        }

        $this->reset(['backupFile', 'confirmRestore']);
        $this->reminderDaysBefore = $this->user()->refresh()->reminder_days_before;
        session()->flash('status', "Đã khôi phục {$stats['groups']} dây hụi, {$stats['rounds']} kỳ, {$stats['entries']} dòng tiền, {$stats['gold_items']} món vàng, {$stats['repair_items']} món đồ, {$stats['family_events']} ngày nhớ, {$stats['health_people']} người trong sổ sức khỏe, {$stats['tasks']} việc cần làm, {$stats['kids']} hồ sơ của con.");
    }

    /**
     * Đổi vai trò tài khoản, chỉ khi chưa có dây nào (document/04-chu-hui.md C9).
     */
    public function switchRole(ChangeRole $changeRole): void
    {
        $user = $this->user();
        $newRole = $user->isHost() ? UserRole::HuiVien : UserRole::ChuHui;

        try {
            $changeRole->handle($user, $newRole);
        } catch (HuiActionException $exception) {
            $this->addError('role', $exception->getMessage());

            return;
        }

        session()->flash('status', 'Đã chuyển sang vai trò '.mb_strtolower($newRole->label()).'.');
        $this->redirectRoute('settings', navigate: false);
    }

    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.settings.settings-page', [
            'hasPin' => $this->user()->pin_hash !== null,
            'isHost' => $this->user()->isHost(),
            'roleLabel' => $this->user()->role->label(),
        ]);
    }

    private function currentPinMatches(User $user): bool
    {
        if ($user->pin_hash === null || Hash::check($this->currentPin, $user->pin_hash)) {
            return true;
        }

        $this->addError('currentPin', 'Mã PIN hiện tại không đúng.');

        return false;
    }

    private function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
