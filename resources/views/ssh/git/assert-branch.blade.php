cd {!! $path !!}
if ! git symbolic-ref --quiet HEAD | grep -Fxq -- "refs/heads/"{!! $branch !!}; then
    echo 'VITO_SSH_ERROR: The checked-out branch does not match the deployment branch. Update the branch in site settings.' >&2
    exit 1
fi

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo 'VITO_SSH_ERROR: The deployment checkout contains local changes. Commit or stash them before deploying.' >&2
    exit 1
fi
