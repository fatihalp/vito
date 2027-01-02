<?php

namespace App\Http\Controllers\Webhook;

use App\Actions\Site\Deploy;
use App\Enums\DeploymentTrigger;
use App\Http\Controllers\Controller;
use App\Models\GitHook;
use App\Models\ServerLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\RouteAttributes\Attributes\Post;
use Throwable;

class GitHookController extends Controller
{
    #[Post('api/git-hooks', name: 'webhooks.git-hooks')]
    public function __invoke(Request $request): JsonResponse
    {
        $secret = $request->input('secret');

        if (! is_string($secret) || $secret === '') {
            abort(404);
        }

        
        $gitHook = GitHook::query()
            ->where('secret', $secret)
            ->firstOrFail();

        if (! $gitHook->site) {
            $gitHook->destroyHook();

            return response()->json([
                'success' => true,
            ]);
        }

        foreach ($gitHook->actions as $action) {
            
            $sourceControl = $gitHook->site->sourceControl;
            $webhookBranch = $sourceControl->provider()->getWebhookBranch($request->array());
            if ($action == 'deploy' && $gitHook->site->branch === $webhookBranch) {
                try {
                    app(Deploy::class)->run($gitHook->site, trigger: DeploymentTrigger::WEBHOOK);
                } catch (Throwable $e) {
                    ServerLog::log(
                        $gitHook->site->server,
                        'deploy-failed',
                        $e->getMessage(),
                        $gitHook->site
                    );
                    Log::error('git-hook-exception', ['site_id' => $gitHook->site_id, 'error' => $e->getMessage()]);
                }
            }
        }

        return response()->json([
            'success' => true,
        ]);
    }
}
