<?php

namespace App\Http\Controllers;

use App\Actions\Site\CancelSiteInstallation;
use App\Actions\Site\CreateSite;
use App\Actions\Site\DisableSsl;
use App\Actions\Site\EnableSsl;
use App\Actions\Site\GetAccessibleSites;
use App\Actions\Site\GetCommitsBehind;
use App\Actions\Site\GetSiteCreationDefaults;
use App\Actions\Site\GetSiteDiskUsage;
use App\Actions\Site\GetSites;
use App\Actions\Site\RetrySite;
use App\Helpers\QueryBuilder;
use App\Http\Resources\ServerLogResource;
use App\Http\Resources\SiteDiskUsageResource;
use App\Http\Resources\SiteResource;
use App\Models\Server;
use App\Models\Site;
use App\Tables\SiteTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Post;

#[Middleware(['auth'])]
class SiteController extends Controller
{

    #[Get('/sites', name: 'sites.all')]
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', user()->currentProject);
        $result = app(GetAccessibleSites::class)->get(user(), $request->input());
        $gitFilter = app(GetCommitsBehind::class)->scan($result['query'], $request->input());

        $sites = SiteTable::make($gitFilter['query'])
            ->withCommitsBehind($gitFilter['behind'])
            ->withGrouping($result['groupBy'])
            ->paginate();

        return Inertia::render('sites/index', [
            'sites' => $sites,
            'groupBy' => $result['groupBy'],
            'gitStatus' => $request->input('git_status', 'all'),
            'gitStatusChecking' => $gitFilter['checking'],
        ]);
    }

    #[Get('/sites/create', name: 'sites.all.create')]
    public function createGlobal(Request $request): Response
    {
        $this->authorize('viewAny', user()->currentProject);

        return Inertia::render('sites/create');
    }

    #[Get('/servers/{server}/sites', name: 'sites')]
    public function server(Request $request, Server $server): Response
    {
        $this->authorize('viewAny', [Site::class, $server]);
        $gitFilter = app(GetCommitsBehind::class)->scan($server->sites()->getQuery(), $request->input());

        return Inertia::render('sites/index', [
            'sites' => SiteTable::make($gitFilter['query'])->withCommitsBehind($gitFilter['behind'])->forServer($server)->simplePaginate(),
            'gitStatus' => $request->input('git_status', 'all'),
            'gitStatusChecking' => $gitFilter['checking'],
        ]);
    }

    #[Get('/servers/{server}/sites/create', name: 'sites.create')]
    public function create(Server $server): Response
    {
        $this->authorize('create', [Site::class, $server]);

        return Inertia::render('sites/create');
    }

    #[Get('/sites/disk-usage', name: 'sites.disk-usage')]
    public function diskUsage(Request $request): SiteDiskUsageResource
    {
        $this->authorize('viewAny', user()->currentProject);

        return new SiteDiskUsageResource(app(GetSiteDiskUsage::class)->get($request->user(), $request->input()));
    }

    #[Get('/sites/json', name: 'sites.json')]
    public function json(Request $request): ResourceCollection
    {
        $this->authorize('viewAny', user()->currentProject);

        $currentServerId = $request->integer('current_server_id') ?: null;
        $sites = app(GetSites::class)->getGlobal(user(), $request->input(), $currentServerId, 10);

        return SiteResource::collection($sites);
    }

    #[Get('/servers/{server}/sites-json', name: 'sites.server.json')]
    public function serverJson(Request $request, Server $server): ResourceCollection
    {
        $this->authorize('viewAny', [Site::class, $server]);

        $sites = app(GetSites::class)->get($server, $request->input(), 10);

        return SiteResource::collection($sites);
    }

    #[Get('/servers/{server}/site-creation-defaults', name: 'sites.creation-defaults')]
    public function creationDefaults(Server $server): JsonResponse
    {
        $this->authorize('viewAny', [Site::class, $server]);

        return response()->json(app(GetSiteCreationDefaults::class)->get($server, user()));
    }

    

    #[Post('/servers/{server}/sites/', name: 'sites.store')]
    public function store(Request $request, Server $server): RedirectResponse
    {
        $this->authorize('create', [Site::class, $server]);

        $site = app(CreateSite::class)->create($server, $request->all());

        return redirect()->route('application', ['server' => $server, 'site' => $site])
            ->with('info', 'Installing site, please wait...');
    }

    #[Post('/servers/{server}/sites/{site}/switch', name: 'sites.switch')]
    public function switch(Server $server, Site $site): RedirectResponse
    {
        $this->authorize('view', [$site, $server]);

        try {
            $previousUrl = URL::previous();
            $previousRequest = Request::create($previousUrl);
            $previousRoute = app('router')->getRoutes()->match($previousRequest);

            if ($previousRoute->hasParameter('site') && $previousRoute->getName()) {
                if (count($previousRoute->parameters()) > 2) {
                    return redirect()->route('application', ['server' => $server->id, 'site' => $site->id]);
                }

                return redirect()->route($previousRoute->getName(), ['server' => $server, 'site' => $site->id]);
            }
        } catch (\Throwable) {
        }

        return redirect()->route('application', ['server' => $server->id, 'site' => $site->id]);
    }

    #[Post('/servers/{server}/sites/{site}/retry', name: 'sites.retry')]
    public function retry(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(RetrySite::class)->retry($site, $request->all());

        return back()
            ->with('info', 'Retrying site installation...');
    }

    #[Post('/servers/{server}/sites/{site}/cancel-installation', name: 'sites.cancel-installation')]
    public function cancelInstallation(Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(CancelSiteInstallation::class)->cancel($site);

        return back()
            ->with('info', 'Site installation cancelled.');
    }

    #[Post('/servers/{server}/sites/{site}/enable-ssl', name: 'sites.enable-ssl')]
    public function enableSsl(Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(EnableSsl::class)->enable($site);

        return back()
            ->with('success', 'SSL enabled successfully.');
    }

    #[Post('/servers/{server}/sites/{site}/disable-ssl', name: 'sites.disable-ssl')]
    public function disableSsl(Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(DisableSsl::class)->disable($site);

        return back()
            ->with('success', 'SSL disabled successfully.');
    }

    #[Get('/servers/{server}/sites/{site}/logs', name: 'sites.logs')]
    public function logs(Server $server, Site $site): Response
    {
        $this->authorize('view', [$site, $server]);

        $logs = $site->logs()->latest();
        $logs = QueryBuilder::for($logs)
            ->searchableFields(['name'])
            ->query()
            ->simplePaginate(config('web.pagination_size'), pageName: 'logsPage');

        return Inertia::render('sites/logs', [
            'logs' => ServerLogResource::collection($logs),
        ]);
    }
}
