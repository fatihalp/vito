cd {!! $path !!}
git switch --no-overwrite-ignore -- {!! $branch !!}
git merge --ff-only --no-overwrite-ignore -- {!! $remoteRef !!}

if [ "$(git rev-parse HEAD)" != "$(git rev-parse {!! $remoteRef !!})" ]; then
    echo 'The local installation branch has commits that are missing from origin.' >&2
    exit 1
fi
