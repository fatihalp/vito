cd {!! $path !!}
branch={!! $branch !!}
git check-ref-format --branch "$branch" >/dev/null
head="refs/heads/$branch"
tracking="refs/remotes/origin/$branch"
git show-ref --verify --quiet "$tracking"

if [ -n "$(git status --porcelain --untracked-files=no)" ]; then
    echo 'VITO_SSH_ERROR: Commit or stash local changes before switching branches' >&2
    exit 1
fi

if git show-ref --verify --quiet "$head"; then
    if ! git merge-base --is-ancestor "$head" "$tracking"; then
        echo 'VITO_SSH_ERROR: The local branch contains commits outside the remote branch' >&2
        exit 1
    fi

    git switch --no-guess --no-overwrite-ignore -- "$branch"
    git merge --ff-only --no-overwrite-ignore -- "$tracking"
else
    git switch --no-overwrite-ignore --track -c "$branch" "$tracking"
fi
