@if (isset($replacesReleasePath))
if [ "$(readlink "{{ $site->basePath() }}/current")" = "{{ $replacesReleasePath }}" ]; then
    ln -sfn {{ $releasePath }} {{ $site->basePath() }}/current
    echo "Version {{ basename($releasePath) }} restored."
fi
@else
ln -sfn {{ $releasePath }} {{ $site->basePath() }}/current

echo "Version {{ basename($releasePath) }} activated! 🎉"
@endif
