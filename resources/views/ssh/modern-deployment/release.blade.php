current={!! escapeshellarg($site->basePath().'/current') !!}
release={!! escapeshellarg($releasePath) !!}
@if (isset($replacesRelease))
if [ "$(readlink -- "$current")" != {!! escapeshellarg($replacesRelease) !!} ]; then
    exit 0
fi
@endif

ln -sfnT -- "$release" "$current"
echo "Version $(basename -- "$release") activated!"
