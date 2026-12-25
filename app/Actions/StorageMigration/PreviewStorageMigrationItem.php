<?php

namespace App\Actions\StorageMigration;

use App\Models\StorageMigration;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PreviewStorageMigrationItem
{
    public function url(StorageMigration $storageMigration, int $itemId, array $input): string
    {
        $side = Validator::make($input, [
            'side' => ['required', Rule::in(['source', 'target'])],
        ])->validate()['side'];

        $item = $storageMigration->items()->findOrFail($itemId);
        $storage = $storageMigration->{$side};
        abort_if($storage === null, 404);

        return $storage->provider()->presignedUrl($storage->credentials, $item->{"{$side}_key"});
    }
}
