<?php

namespace App\Actions\Database;

use App\Services\Database\Database as DatabaseHandler;
use Illuminate\Validation\ValidationException;

class ResolveDefaultCharset
{
    public function resolve(DatabaseHandler $handler, string $field = 'server_id'): array
    {
        $charsetData = $handler->getCharsets();
        $charset = (string) ($charsetData['defaultCharset'] ?? array_key_first($charsetData['charsets']));
        $collation = (string) ($charsetData['charsets'][$charset]['default'] ?? $charsetData['charsets'][$charset]['list'][0] ?? '');

        if ($charset === '' || $collation === '') {
            throw ValidationException::withMessages([$field => 'Could not determine database charset settings.']);
        }

        return ['charset' => $charset, 'collation' => $collation];
    }
}
