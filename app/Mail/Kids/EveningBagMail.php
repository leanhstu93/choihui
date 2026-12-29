<?php

declare(strict_types=1);

namespace App\Mail\Kids;

use App\Models\Kids\KidHomework;
use App\Models\Kids\KidProfile;
use App\Models\Kids\KidTimetableDay;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email 19:00 nhắc soạn cặp cho ngày mai (document/11-goc-cua-con.md mục 10).
 */
class EveningBagMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<array{kid: KidProfile, day: KidTimetableDay|null, homework: Collection<int, KidHomework>}>  $kids
     */
    public function __construct(public User $user, public array $kids, public CarbonImmutable $today) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Soạn cặp cho '.implode(', ', array_map(fn (array $row): string => $row['kid']->nickname, $this->kids)).': ngày mai '.mb_strtolower(KidTimetableDay::weekdayLabel($this->today->addDay()->dayOfWeekIso)));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.kids.evening-bag');
    }
}
