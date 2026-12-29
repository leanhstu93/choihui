<?php

declare(strict_types=1);

namespace App\Actions\Kids;

use App\Domain\Kids\StoryShelf;
use App\Exceptions\KidsActionException;
use App\Models\Kids\KidBook;
use App\Models\Kids\KidProfile;

/**
 * Tủ sách: bố mẹ thêm sách giấy, con ghi đã đọc và thích hay không (document/11-goc-cua-con.md mục 11).
 */
final class SaveKidBook
{
    public function add(KidProfile $profile, string $title): KidBook
    {
        if ($profile->books()->count() >= KidBook::MAX_PER_KID) {
            throw new KidsActionException('Tủ sách đã đầy, bạn xóa bớt cuốn cũ nhé.');
        }

        return $profile->books()->create(['title' => $title]);
    }

    public function markRead(KidBook $book, string $feeling): void
    {
        $this->checkFeeling($feeling);
        $book->fill(['read_on' => $book->read_on ?? now()->toImmutable()->startOfDay(), 'feeling' => $feeling])->save();
    }

    /**
     * Đọc lại truyện cũ thì chỉ đổi cảm nhận, giữ ngày đọc lần đầu.
     */
    public function finishStory(KidProfile $profile, string $storyKey, string $feeling): void
    {
        $this->checkFeeling($feeling);
        $story = StoryShelf::find($storyKey) ?? throw new KidsActionException('Truyện này không còn nữa.');
        $this->markRead($profile->books()->createOrFirst(['story_key' => $storyKey], ['title' => $story['title']]), $feeling);
    }

    public function delete(KidBook $book): void
    {
        $book->delete();
    }

    private function checkFeeling(string $feeling): void
    {
        if (! isset(KidBook::FEELINGS[$feeling])) {
            throw new KidsActionException('Con chọn lại cảm nhận nhé.');
        }
    }
}
