@if ($within ?? null)
    @include('ssh.os.resolve-file-within', ['onFailure' => 'rm -f -- '.escapeshellarg($tmpPath).'; exit 1'])
@else
    resolved_path={!! escapeshellarg($path) !!}
@endif
if [ "$(wc -c < {!! escapeshellarg($tmpPath) !!})" -eq {{ (int) $size }} ] && cat {!! escapeshellarg($tmpPath) !!} > "$resolved_path"; then
    rm -f {!! escapeshellarg($tmpPath) !!}
    echo 'File written successfully.'
else
    rm -f {!! escapeshellarg($tmpPath) !!}
    exit 1
fi
