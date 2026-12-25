<?php

namespace App\Http\Controllers;

use App\Actions\Backup\ManageBackupFile;
use App\Actions\Backup\RestoreBackup;
use App\Http\Resources\BackupFileResource;
use App\Http\Resources\BackupRestoreResource;
use App\Http\Resources\BackupResource;
use App\Models\Backup;
use App\Models\BackupFile;
use App\Models\NotificationChannel;
use App\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Middleware;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;

#[Prefix('servers/{server}/backups/{backup}/files')]
#[Middleware(['auth'])]
class BackupFileController extends Controller
{

    #[Get('/', name: 'backup-files')]
    public function index(Server $server, Backup $backup): Response
    {
        abort_unless($backup->server_id === $server->id, 404);

        $this->authorize('viewAny', [BackupFile::class, $backup]);

        return Inertia::render('backups/files', [
            'backup' => BackupResource::make($backup->load(['server.databases', 'storage', 'database', 'cluster', 'lastFile.server', 'lastFullFile'])),
            'files' => BackupFileResource::collection(
                $backup->files()->with(['server', 'backup.storage', 'backup.database', 'backup.cluster'])->latest()->simplePaginate(config('web.pagination_size'))
            ),
            'hasNotificationChannels' => NotificationChannel::query()->exists(),
            'restores' => BackupRestoreResource::collection($backup->restores()->with('server', 'file')->latest('id')->limit(10)->get()),
        ]);
    }

    #[Get('/{backupFile}/download', name: 'backup-files.download')]
    public function download(Server $server, Backup $backup, BackupFile $backupFile): JsonResponse
    {
        abort_unless($backup->server_id === $server->id && $backupFile->backup_id === $backup->id, 404);

        $this->authorize('download', $backupFile);

        return response()->json([
            'url' => app(ManageBackupFile::class)->downloadUrl($backupFile),
        ]);
    }

    #[Post('/{backupFile}/restore', name: 'backup-files.restore')]
    public function restore(Request $request, Server $server, Backup $backup, BackupFile $backupFile): RedirectResponse
    {
        abort_unless($backup->server_id === $server->id && $backupFile->backup_id === $backup->id, 404);

        $this->authorize('update', $backupFile);

        app(RestoreBackup::class)->restore($backupFile, $request->input());

        return back()
            ->with('info', 'Backup is being restored...');
    }

    #[Delete('/{backupFile}', name: 'backup-files.destroy')]
    public function destroy(Server $server, Backup $backup, BackupFile $backupFile): RedirectResponse
    {
        abort_unless($backup->server_id === $server->id && $backupFile->backup_id === $backup->id, 404);

        $this->authorize('delete', $backupFile);

        app(ManageBackupFile::class)->delete($backupFile);

        return back()
            ->with('info', 'Backup file is being deleted...');
    }
}
