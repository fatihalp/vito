@php($sharedResources = data_get($site->type_data, 'modern_deployment_shared_resources', []))

release_root=$(realpath -e -- {!! escapeshellarg($releasePath) !!})
shared_root={!! escapeshellarg($site->basePath().'/source') !!}
@if (count($sharedResources) > 0)
@foreach ($sharedResources as $resource)
resource={!! escapeshellarg($resource) !!}
case "$resource" in
    ''|/*|.|..|.git|*/.|*/..|*/.git|./*|../*|.git/*|*/./*|*/../*|*/.git/*)
        echo 'VITO_SSH_ERROR: Invalid shared resource path' >&2
        exit 1
        ;;
esac
parent=$(dirname -- "$release_root/$resource")
if [ "$(realpath -m -- "$parent")" != "$parent" ]; then
    echo 'VITO_SSH_ERROR: Invalid parent for shared resource' >&2
    exit 1
fi
test -e "$shared_root/$resource"
mkdir -p -- "$parent"
rm -rf -- "$release_root/$resource"
ln -sfnT -- "$shared_root/$resource" "$release_root/$resource"
echo "$resource linked"
@endforeach
@endif
