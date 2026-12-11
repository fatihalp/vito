if ! resolved_path=$(realpath -m -- {!! escapeshellarg($path) !!}); then
    {!! $onFailure !!}
fi
case "$resolved_path" in
    {!! escapeshellarg(rtrim($within, '/').'/') !!}*) ;;
    *) {!! $onFailure !!} ;;
esac
