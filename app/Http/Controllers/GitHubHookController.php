<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\GitHub;
use Illuminate\Http\Request;

class GitHubHookController extends Controller
{
    public function __invoke(Request $request, Project $project)
    {
        $integration = $project->integration('github');
        $secret = $integration?->config['webhook_secret'] ?? '';
        $signature = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless($secret !== '' && hash_equals($signature, (string) $request->header('X-Hub-Signature-256')), 404);
        $payload = $request->isJson() ? $request->json()->all() : (json_decode((string) $request->input('payload'), true) ?: []);
        GitHub::handleEvent($project, $integration, (string) $request->header('X-GitHub-Event'), $payload);

        return response()->noContent();
    }
}
