<?php

namespace App\Services;

use App\Models\Feedback;
use App\Models\Integration;
use App\Models\Project;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GitHub
{
    private static function client(Integration $integration)
    {
        return Http::withToken($integration->config['token'] ?? '')->acceptJson()->timeout(10)
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'VylarisFeedback'])
            ->baseUrl('https://api.github.com/repos/'.$integration->config['repo']);
    }

    public static function createIssue(Integration $integration, Feedback $feedback): string
    {
        $url = route('portal.feedback.show', [$feedback->project, $feedback->number]);
        $issue = self::client($integration)->post('/issues', [
            'title' => $feedback->title,
            'body' => $feedback->body."\n\n---\nVylarisFeedback #{$feedback->number}: {$url}",
        ])->throw()->json();
        $feedback->update(['github_url' => $issue['html_url']]);
        FeedbackService::history($feedback, 'github', null, $issue['html_url']);

        return $issue['html_url'];
    }

    public static function validUrl(string $url): bool
    {
        return (bool) preg_match('~^https://github\.com/[\w.-]+/[\w.-]+/(issues|pull)/\d+$~', $url);
    }

    /** Verarbeitet ein bereits signaturgeprüftes GitHub-Ereignis. */
    public static function handleEvent(Project $project, Integration $integration, string $event, array $payload): void
    {
        $object = $payload[$event === 'pull_request' ? 'pull_request' : 'issue'] ?? null;
        if (! in_array($event, ['issues', 'pull_request'], true) || ! $object || strcasecmp($payload['repository']['full_name'] ?? '', $integration->config['repo']) !== 0) {
            return;
        }
        $map = match (true) {
            ($payload['action'] ?? '') === 'closed' && ($event === 'issues' ? ($object['state_reason'] ?? '') !== 'not_planned' : ! empty($object['merged'])) => $integration->config['closed_status_id'] ?? null,
            ($payload['action'] ?? '') === 'reopened' => $integration->config['reopened_status_id'] ?? null,
            default => null,
        };
        if (! $map || ! ($status = $project->statuses()->find($map))) {
            return;
        }
        foreach (Feedback::where('project_id', $project->id)->where('github_url', $object['html_url'] ?? '')->with('project', 'status')->get() as $feedback) {
            FeedbackService::changeStatus($feedback, $status, 'GitHub');
        }
    }

    /** Legt für neue GitHub-Releases Changelog-Entwürfe an. */
    public static function importReleases(Project $project, Integration $integration, int $userId): int
    {
        $count = 0;
        foreach (self::client($integration)->get('/releases', ['per_page' => 10])->throw()->json() as $release) {
            $version = $release['tag_name'] ?? '';
            if (! empty($release['draft']) || $version === '' || $project->changelogEntries()->withTrashed()->where('version', $version)->exists()) {
                continue;
            }
            $project->changelogEntries()->create([
                'title' => Str::limit($release['name'] ?: $version, 150, ''), 'body' => $release['body'] ?: $version,
                'version' => Str::limit($version, 40, ''), 'category' => 'feature', 'status' => 'draft', 'user_id' => $userId,
            ]);
            $count++;
        }

        return $count;
    }
}
