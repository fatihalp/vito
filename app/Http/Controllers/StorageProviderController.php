<?php

namespace App\Http\Controllers;

use App\Actions\Projects\GetProjectScope;
use App\Actions\StorageProvider\CreateStorageProvider;
use App\Actions\StorageProvider\DeleteStorageProvider;
use App\Actions\StorageProvider\EditStorageProvider;
use App\Actions\StorageProvider\TestStorageProviderConnection;
use App\Http\Resources\StorageProviderResource;
use App\Models\StorageProvider;
use App\Tables\StorageProviderTable;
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

#[Prefix('settings/storage-providers')]
#[Middleware(['auth'])]
class StorageProviderController extends Controller
{
    #[Get('/', name: 'storage-providers')]
    public function index(): Response
    {
        $this->authorize('viewAny', StorageProvider::class);

        $user = user();

        return Inertia::render('storage-providers/index', [
            'storageProviders' => StorageProviderTable::make(
                StorageProvider::forCurrentScope($user)
            )->simplePaginate(),
        ]);
    }

    #[Get('/json', name: 'storage-providers.json')]
    public function json(): ResourceCollection
    {
        $this->authorize('viewAny', StorageProvider::class);

        $user = user();
        $storageProviders = StorageProvider::forCurrentScope($user)
            ->get();

        return StorageProviderResource::collection($storageProviders);
    }

    #[Post('/', name: 'storage-providers.store')]
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', StorageProvider::class);

        $projectId = $request->boolean('global') ? null : app(GetProjectScope::class)->projectId(user());

        app(CreateStorageProvider::class)->create(user(), $request->all(), $projectId);

        return back()->with('success', 'Storage provider created.');
    }

    #[Post('/{storageProvider}/test', name: 'storage-providers.test')]
    public function test(
        Request $request,
        StorageProvider $storageProvider,
        TestStorageProviderConnection $action,
    ): JsonResponse {
        $this->authorize('view', $storageProvider);

        return response()->json($action->test($storageProvider, $request->query('mode')));
    }

    #[Patch('/{storageProvider}', name: 'storage-providers.update')]
    public function update(Request $request, StorageProvider $storageProvider): RedirectResponse
    {
        $this->authorize('update', $storageProvider);

        $projectId = $request->boolean('global') ? null : app(GetProjectScope::class)->projectId(user(), $storageProvider->project_id);

        app(EditStorageProvider::class)->edit($storageProvider, $request->all(), $projectId);

        return back()->with('success', 'Storage provider updated.');
    }

    #[Delete('{storageProvider}', name: 'storage-providers.destroy')]
    public function destroy(StorageProvider $storageProvider): RedirectResponse
    {
        $this->authorize('delete', $storageProvider);

        app(DeleteStorageProvider::class)->delete($storageProvider);

        return to_route('storage-providers')->with('success', 'Storage provider deleted.');
    }
}
