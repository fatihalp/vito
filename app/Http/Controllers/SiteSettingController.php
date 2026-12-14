<?php

namespace App\Http\Controllers;

use App\Actions\Site\AttachSourceControl;
use App\Actions\Site\DeleteSite;
use App\Actions\Site\GetCurrentBranch;
use App\Actions\Site\PreviewVhost;
use App\Actions\Site\UpdateBasicAuth;
use App\Actions\Site\UpdateBranch;
use App\Actions\Site\UpdateForceSsl;
use App\Actions\Site\UpdatePHPSettings;
use App\Actions\Site\UpdatePHPVersion;
use App\Actions\Site\UpdatePort;
use App\Actions\Site\UpdateSiteName;
use App\Actions\Site\UpdateSiteSuspension;
use App\Actions\Site\UpdateSiteType;
use App\Actions\Site\UpdateSiteWorkerEnvironment;
use App\Actions\Site\UpdateSourceControl;
use App\Actions\Site\UpdateStartCommand;
use App\Actions\Site\UpdateVhost;
use App\Actions\Site\UpdateVhostGeneration;
use App\Actions\Site\UpdateVhostTemplate;
use App\Actions\Site\UpdateWebDirectory;
use App\Actions\Site\WorkerStartCommandUpdateResult;
use App\Actions\Worker\WorkerEnvironmentUpdateResult;
use App\Helpers\EnvParser;
use App\Http\Resources\SourceControlResource;
use App\Models\Server;
use App\Models\Site;
use App\SiteTypes\AbstractProxiedSiteType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Patch;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

#[Prefix('/servers/{server}/sites/{site}/settings')]
#[Middleware(['auth'])]
class SiteSettingController extends Controller
{

    #[Get('/', name: 'site-settings')]
    public function index(Request $request, Server $server, Site $site): Response|RedirectResponse
    {
        $this->authorize('view', [$site, $server]);

        if ($site->isInstalling()) {
            return redirect()->route('application', ['server' => $server->id, 'site' => $site->id])
                ->with('warning', $site->isInstallationFailed()
                    ? 'Site settings are unavailable because installation failed. Resolve the installation error and retry the installation.'
                    : 'Site settings will be available after installation completes. Please wait for the installation to finish.');
        }

        $canUpdate = $request->user()->can('update', [$site, $server]);

        return Inertia::render('site-settings/index', [
            'sourceControl' => $site->sourceControl ? SourceControlResource::make($site->sourceControl) : null,
            'repositoryUrl' => fn (): ?string => $site->getRepositoryWebUrl(),
            'canUpdateName' => $canUpdate,
            'canChangeToLaravel' => $canUpdate && app(UpdateSiteType::class)->canChangeToLaravel($site),
            'currentBranch' => filled($site->branch)
                ? Inertia::defer(fn (): ?string => app(GetCurrentBranch::class)->get($site), rescue: true)
                : null,
        ]);
    }

    #[Patch('/type', name: 'site-settings.update-type')]
    public function updateType(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateSiteType::class)->update($site, $request->input());

        return back()->with('success', 'Site type changed to Laravel. Deployment scripts and server files were preserved.');
    }

    #[Patch('/name', name: 'site-settings.update-name')]
    public function updateName(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateSiteName::class)->update($site, $request->input());

        return back()->with('success', 'Site name updated successfully.');
    }

    

    #[Patch('/branch', name: 'site-settings.update-branch')]
    public function updateBranch(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateBranch::class)->update($site, $request->input());

        return back()->with('success', 'Branch updated successfully.');
    }

    #[Patch('/attach-source-control', name: 'site-settings.attach-source-control')]
    public function attachSourceControl(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(AttachSourceControl::class)->attach($site, $request->input());

        return back()->with('success', 'Source control attached successfully.');
    }

    #[Patch('/source-control', name: 'site-settings.update-source-control')]
    public function updateSourceControl(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateSourceControl::class)->update($site, $request->input());

        return back()->with('success', 'Source control updated successfully.');
    }

    

    #[Patch('/php-version', name: 'site-settings.update-php-version')]
    public function updatePHPVersion(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdatePHPVersion::class)->update($site, $request->input());

        return back()->with('success', 'PHP version updated successfully.');
    }

    

    #[Patch('/php-settings', name: 'site-settings.update-php-settings')]
    public function updatePHPSettings(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        abort_unless($site->supportsPhpSettings(), 404);

        app(UpdatePHPSettings::class)->update($site, $request->input());

        return back()->with('success', 'PHP settings updated successfully.');
    }

    

    #[Patch('/web-directory', name: 'site-settings.update-web-directory')]
    public function updateWebDirectory(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateWebDirectory::class)->update($site, $request->input());

        return back()->with('success', 'Web directory updated successfully.');
    }

    

    #[Patch('/port', name: 'site-settings.update-port')]
    public function updatePort(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdatePort::class)->update($site, $request->input());

        return back()->with('success', 'Port updated and VHost regenerated.');
    }

    

    #[Patch('/start-command', name: 'site-settings.update-start-command')]
    public function updateStartCommand(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        $result = app(UpdateStartCommand::class)->update($site, $request->input());

        return match ($result) {
            WorkerStartCommandUpdateResult::PreFirstDeploy => back()->with(
                'info',
                'Start command saved. It will be used when the site is first deployed.',
            ),
            WorkerStartCommandUpdateResult::PendingRestart => back()->with(
                'warning',
                'Start command updated. The worker is still running with the previous command — restart the worker or deploy to apply.',
            ),
            WorkerStartCommandUpdateResult::Restarting => back()->with(
                'info',
                'Start command updated. The worker is restarting to apply the change.',
            ),
        };
    }

    #[Get('/worker-env', name: 'site-settings.worker-env')]
    public function workerEnv(Server $server, Site $site): JsonResponse
    {
        $this->authorize('view', [$site, $server]);

        $type = $site->type();
        if (! $type instanceof AbstractProxiedSiteType) {
            abort(404);
        }

        return response()->json([
            'variables' => EnvParser::maskSecrets(
                $type->bootstrapWorker()->environment ?? $site->worker_environment ?? []
            ),
        ]);
    }

    

    #[Patch('/worker-env', name: 'site-settings.update-worker-env')]
    public function updateWorkerEnv(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        if (! $site->type() instanceof AbstractProxiedSiteType) {
            abort(404);
        }

        $result = app(UpdateSiteWorkerEnvironment::class)->update($site, $request->input());

        return match ($result) {
            WorkerEnvironmentUpdateResult::PreFirstDeploy => back()->with(
                'info',
                'Environment saved. It will be applied when the application worker is created on the first deploy.',
            ),
            WorkerEnvironmentUpdateResult::PendingRestart => back()->with(
                'warning',
                'Environment updated. The worker is still running with the previous variables — restart it or deploy to apply.',
            ),
            WorkerEnvironmentUpdateResult::Restarting => back()->with(
                'info',
                'Environment updated. The worker is restarting to apply the change.',
            ),
        };
    }

    #[Get('/vhost', name: 'site-settings.vhost')]
    public function vhost(Server $server, Site $site): JsonResponse
    {
        $this->authorize('update', [$site, $server]);

        return response()->json([
            'vhost' => $site->webserver()->getVHost($site),
        ]);
    }

    #[Post('/vhost-preview', name: 'site-settings.vhost-preview')]
    public function vhostPreview(Request $request, Server $server, Site $site): JsonResponse
    {
        $this->authorize('update', [$site, $server]);

        return response()->json([
            'vhost' => app(PreviewVhost::class)->preview($site, $request->input()),
        ]);
    }

    #[Put('/vhost', name: 'site-settings.update-vhost')]
    public function updateVhost(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateVhost::class)->update($site, $request->input());

        return back()->with('success', 'VHost updated successfully.');
    }

    #[Get('/vhost-template', name: 'site-settings.vhost-template')]
    public function vhostTemplate(Server $server, Site $site): JsonResponse
    {
        $this->authorize('update', [$site, $server]);

        return response()->json([
            'template' => $site->vhost_template ?? $site->webserver()->defaultVhostTemplate(),
        ]);
    }

    #[Put('/vhost-template', name: 'site-settings.update-vhost-template')]
    public function updateVhostTemplate(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateVhostTemplate::class)->update($site, $request->input());

        return back()->with('success', 'VHost template updated successfully.');
    }

    #[Post('/vhost-template/reset', name: 'site-settings.reset-vhost-template')]
    public function resetVhostTemplate(Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateVhostTemplate::class)->reset($site);

        return back()->with('success', 'VHost template reset to default.');
    }

    

    #[Patch('/basic-auth', name: 'site-settings.update-basic-auth')]
    public function updateBasicAuth(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateBasicAuth::class)->update($site, $request->input());

        return back()->with('success', 'Basic auth settings updated successfully.');
    }

    #[Patch('/vhost-generation', name: 'site-settings.update-vhost-generation')]
    public function updateVhostGeneration(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        app(UpdateVhostGeneration::class)->update($site, $request->input());

        return back()->with('success', 'VHost generation setting updated successfully.');
    }


    #[Post('/toggle-force-ssl', name: 'site-settings.toggle-force-ssl')]
    public function toggleForceSsl(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        $enabled = app(UpdateForceSsl::class)->update($site, $request->input());

        return back()->with('success', $enabled ? 'Force SSL enabled successfully.' : 'Force SSL disabled successfully.');
    }

    #[Post('/toggle-suspension', name: 'site-settings.toggle-suspension')]
    public function toggleSuspension(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('update', [$site, $server]);

        $suspended = app(UpdateSiteSuspension::class)->update($site, $request->input());

        return back()->with('success', $suspended ? 'Site suspended. Visitors now receive a 503 response.' : 'Site resumed and is being served again.');
    }

    #[Delete('/', name: 'site-settings.destroy')]
    public function destroy(Request $request, Server $server, Site $site): RedirectResponse
    {
        $this->authorize('delete', [$site, $server]);

        app(DeleteSite::class)->delete($site, $request->input());

        return redirect()->route('sites', ['server' => $server])
            ->with('info', 'Site is being deleted.');
    }
}
