<?php

declare(strict_types=1);

namespace App\Mail\Kids;

use App\Models\User;
use App\Queries\Kids\WeeklyKidReport;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email tối chủ nhật: tuần học của các con (document/11-goc-cua-con.md mục 10).
 *
 * @phpstan-import-type Report from WeeklyKidReport
 */
class WeeklyKidReportMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<Report>  $reports
     */
    public function __construct(public User $user, public array $reports, public CarbonImmutable $monday) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Tuần học của '.implode(', ', array_map(fn (array $report): string => $report['kid']->nickname, $this->reports)).' ('.$this->monday->format('d/m').' – '.$this->monday->addDays(6)->format('d/m').')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.kids.weekly-report');
    }
}
