<?php

namespace App\Jobs;

use App\Models\SurveyInvitation;
use App\Services\Surveys;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendSurveyInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 300;

    public function __construct(public int $invitationId) {}

    public function handle(): void
    {
        $invitation = SurveyInvitation::with('survey.project.organization')->find($this->invitationId);
        if (! $invitation || $invitation->sent_at || $invitation->responded_at || ! $invitation->survey->isActive()) {
            return;
        }
        app()->setLocale($invitation->survey->project->locale ?: 'de');
        Surveys::send($invitation);
    }

    public function failed(?Throwable $e): void
    {
        SurveyInvitation::whereKey($this->invitationId)->update(['failed_at' => now()]);
    }
}
