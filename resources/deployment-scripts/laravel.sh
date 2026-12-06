deployment_ref="refs/heads/${BRANCH:-}"
if ! git check-ref-format "$deployment_ref"; then
    echo 'Deployment stopped. The configured Git branch is invalid.' >&2
    exit 1
fi

repository_prefix=$(git rev-parse --show-prefix) || exit 1
current_ref=$(git symbolic-ref --quiet HEAD) || exit 1
if [ -n "$repository_prefix" ] || [ "$current_ref" != "$deployment_ref" ]; then
    echo 'Deployment stopped. The site directory must be at the root of the configured Git branch checkout.' >&2
    exit 1
fi

working_tree_status=$(git status --porcelain --untracked-files=normal --ignore-submodules=none) || exit 1
if [ -n "$working_tree_status" ]; then
    echo 'Deployment stopped. The Git checkout has local changes or untracked files.' >&2
    exit 1
fi

remote_ref="refs/remotes/origin/$BRANCH"
git fetch --no-tags origin "$deployment_ref:$remote_ref" || exit 1
deployment_commit=$(git rev-parse --verify "$remote_ref^{commit}") || exit 1
if ! git merge-base --is-ancestor HEAD "$deployment_commit"; then
    echo 'Deployment stopped. The local Git branch cannot fast-forward to the configured remote branch.' >&2
    exit 1
fi

git merge --ff-only --no-overwrite-ignore "$deployment_commit" || exit 1

composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan migrate --force

php artisan optimize:clear
php artisan optimize

npm ci
npm run build

echo "✅ Deployment completed successfully!"
