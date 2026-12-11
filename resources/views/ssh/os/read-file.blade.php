@if ($within ?? null)
    @include('ssh.os.resolve-file-within', ['onFailure' => 'exit 1'])
    if [ -f "$resolved_path" ]; then head -c {{ (int) $limit + 1 }} -- "$resolved_path"; fi
@else
    if [ -f {!! escapeshellarg($path) !!} ]; then sudo head -c {{ (int) $limit + 1 }} {!! escapeshellarg($path) !!}; fi
@endif
