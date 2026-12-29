<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Enums\Kids\KidNoteKind;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTeacherNote;
use Carbon\CarbonImmutable;

/**
 * Ghi lại hoặc xóa nhận xét của cô (document/11-goc-cua-con.md mục 10).
 */
final class SaveTeacherNote
{
    public function handle(KidProfile $profile, KidNoteKind $kind, string $content, CarbonImmutable $notedOn): KidTeacherNote
    {
        return $profile->teacherNotes()->create(['kind' => $kind, 'content' => $content, 'noted_on' => $notedOn]);
    }

    public function delete(KidTeacherNote $note): void
    {
        $note->delete();
    }
}
