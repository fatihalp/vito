<?php

namespace App\Http\Controllers;

use App\Actions\Projects\GetProjectScope;

use App\Actions\SourceControl\CheckSourceControlConnection;
use App\Actions\SourceControl\ConnectSourceControl;
use App\Actions\SourceControl\DeleteSourceControl;
use App\Actions\SourceControl\EditSourceControl;
use App\Actions\SourceControl\GetRepoVitoConfig;
use App\Actions\SourceControl\GetSourceControls;
use App\Exceptions\AppError;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\SourceControlResource;
use App\Http\Resources\UserResource;
use App\Models\Project;
use App\Models\Server;
use App\Models\SourceControl;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Patch;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Where;

#[Prefix('settings/source-controls')]
#[Middleware(['auth'])]
class SourceControlController extends Controller
{
    #[Get('/', name: 'source-controls')]
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', SourceControl::class);

        $sourceControls = app(GetSourceControls::class)->get(user(), $request->all());

        $viewer = user();
        $projects = ($viewer->isAdmin() ? Project::query() : $viewer->allProjects())
            ->forResource($viewer)->orderBy('name')->get();
        $users = User::query()
            ->when(! $viewer->can('viewAny', User::class), fn ($query) => $query->whereKey($viewer->id))
            ->orderBy('name')->get();

        $providers = [
            ['value' => 'all', 'label' => 'All Providers'],
            ['value' => 'github', 'label' => 'GitHub'],
            ['value' => 'github-app', 'label' => 'GitHub App'],
            ['value' => 'gitlab', 'label' => 'GitLab'],
            ['value' => 'custom', 'label' => 'Custom'],
        ];

        return Inertia::render('source-controls/index', [
            'sourceControls' => SourceControlResource::collection($sourceControls),
            'projects' => ProjectResource::collection($projects)->resolve(),
            'users' => UserResource::collection($users)->resolve(),
            'providers' => $providers,
            'filters' => [
                'search' => $request->input('search', ''),
                'provider' => $request->input('provider', 'all'),
                'project_id' => $request->input('project_id', 'all'),
                'user_id' => $request->input('user_id', 'all'),
            ],
        ]);
    }

    #[Get('/json', name: 'source-controls.json')]
    public function json(Request $request): ResourceCollection
    {
        $this->authorize('viewAny', SourceControl::class);

        $user = user();
        $serverId = $request->integer('server');

        if ($serverId) {
            $server = Server::query()->findOrFail($serverId);
            $this->authorize('view', $server);

            $sourceControls = SourceControl::usableForServer($server, $user)->with('user')->get();

            return SourceControlResource::collection($sourceControls);
        }

        $sourceControls = SourceControl::forCurrentScope($user)
            ->with('user')
            ->get();

        return SourceControlResource::collection($sourceControls);
    }

    #[Get('/{source_control}/status', name: 'source-controls.status')]
    public function status(SourceControl $sourceControl): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        return response()->json(['connected' => app(CheckSourceControlConnection::class)->check($sourceControl)]);
    }

    #[Get('/{source_control}/repos', name: 'source-controls.repos')]
    public function repos(SourceControl $sourceControl): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        try {
            return response()->json($sourceControl->provider()->getRepos());
        } catch (AppError $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Get('/{source_control}/repos/nocache', name: 'source-controls.repos.nocache')]
    public function liveRepos(SourceControl $sourceControl): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        try {
            return response()->json($sourceControl->provider()->getRepos(false));
        } catch (AppError $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Get('/{source_control}/branches/{repo}', name: 'source-controls.branches')]
    #[Where('repo', '.*')]
    public function branches(SourceControl $sourceControl, string $repo): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        try {
            return response()->json($sourceControl->provider()->getBranches($repo));
        } catch (AppError $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Get('/{source_control}/branches/nocache/{repo}', name: 'source-controls.branches.nocache')]
    #[Where('repo', '.*')]
    public function liveBranches(SourceControl $sourceControl, string $repo): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        try {
            return response()->json($sourceControl->provider()->getBranches($repo, false));
        } catch (AppError $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Get('/{source_control}/vito-config/{repo}', name: 'source-controls.vito-config')]
    #[Where('repo', '.*')]
    public function vitoConfig(Request $request, SourceControl $sourceControl, string $repo, GetRepoVitoConfig $getRepoVitoConfig): JsonResponse
    {
        $this->authorize('view', $sourceControl);

        return response()->json($getRepoVitoConfig->get(
            $sourceControl,
            $repo,
            $request->input('branch')
        ));
    }

    #[Post('/', name: 'source-controls.store')]
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', SourceControl::class);

        $user = user();
        $projectId = $request->boolean('global') ? null : app(GetProjectScope::class)->projectId($user);

        app(ConnectSourceControl::class)->connect($user, $request->all(), $projectId);

        return back()->with('success', 'Source control created.');
    }

    #[Patch('/{sourceControl}', name: 'source-controls.update')]
    public function update(Request $request, SourceControl $sourceControl): RedirectResponse
    {
        $this->authorize('update', $sourceControl);

        $projectId = $request->boolean('global') ? null : app(GetProjectScope::class)->projectId(user(), $sourceControl->project_id);

        app(EditSourceControl::class)->edit($sourceControl, $request->all(), $projectId);

        return back()->with('success', 'Source control updated.');
    }

    #[Delete('{sourceControl}', name: 'source-controls.destroy')]
    public function destroy(SourceControl $sourceControl): RedirectResponse
    {
        $this->authorize('delete', $sourceControl);

        app(DeleteSourceControl::class)->delete($sourceControl);

        return to_route('source-controls')->with('success', 'Source control deleted.');
    }
}
