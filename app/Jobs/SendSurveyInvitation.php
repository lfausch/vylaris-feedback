<?php

namespace App\Jobs;

use App\Models\SurveyInvitation;
use App\Services\Surveys;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Nur noch für Aufträge, die vor einem Update eingeplant wurden. */
class SendSurveyInvitation implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $invitationId) {}

    public function handle(): void
    {
        $invitation = SurveyInvitation::find($this->invitationId);
        if ($invitation && (! $invitation->send_at || $invitation->send_at->isPast())) {
            Surveys::deliver($invitation);
        }
    }
}
