<?php

namespace App\Http\Controllers;

use App\Models\Survey;
use App\Models\SurveyInvitation;
use App\Services\Surveys;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Öffentliche Umfrageseiten: persönlicher Einladungslink oder öffentlicher Link. */
class SurveyController extends Controller
{
    private function locale(Survey $survey): void
    {
        app()->setLocale($survey->project->locale ?: 'de');
    }

    private function page(Survey $survey, ?SurveyInvitation $invitation, string $action, bool $done = false)
    {
        $this->locale($survey);
        $state = $done || $invitation?->responded_at ? 'done' : ($survey->isActive() ? 'open' : 'closed');

        return response()->view('survey.show', compact('survey', 'state', 'action') + ['project' => $survey->project])
            ->header('X-Robots-Tag', 'noindex');
    }

    private function submit(Request $request, Survey $survey, ?SurveyInvitation $invitation)
    {
        $this->locale($survey);
        abort_unless($survey->isActive(), 403);
        abort_if($request->filled('website'), 422);
        Surveys::respond($survey, $request->all(), $invitation);

        return redirect()->to($request->url())->with('survey_done', $survey->id);
    }

    private function open(string $token): Survey
    {
        return Survey::where('token', $token)->where('public_link', true)->where('status', '!=', 'draft')->firstOrFail();
    }

    private function invitation(string $token): SurveyInvitation
    {
        return SurveyInvitation::where('token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        $survey = $this->open($token);

        return $this->page($survey, null, route('survey.submit', $token), session('survey_done') === $survey->id);
    }

    public function store(Request $request, string $token)
    {
        return $this->submit($request, $this->open($token), null);
    }

    public function invited(string $token)
    {
        $invitation = $this->invitation($token);

        return $this->page($invitation->survey, $invitation, route('survey.invited.submit', $token));
    }

    public function storeInvited(Request $request, string $token)
    {
        $invitation = $this->invitation($token);

        return $invitation->responded_at ? redirect()->route('survey.invited', $token) : $this->submit($request, $invitation->survey, $invitation);
    }

    public function optout(string $token)
    {
        $invitation = $this->invitation($token);
        $this->locale($invitation->survey);

        return view('survey.optout', ['survey' => $invitation->survey, 'project' => $invitation->survey->project, 'token' => $token, 'done' => (bool) session('opted_out')]);
    }

    public function storeOptout(string $token)
    {
        $invitation = $this->invitation($token);
        DB::table('survey_optouts')->insertOrIgnore([
            'organization_id' => $invitation->survey->project->organization_id, 'email_hash' => Surveys::emailHash($invitation->email), 'created_at' => now(),
        ]);

        return redirect()->route('survey.optout', $token)->with('opted_out', true);
    }
}
