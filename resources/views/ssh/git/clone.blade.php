@if (empty($usesToken))
@include('ssh.git.ssh-host')
@endif

target={!! $path !!}
if [ -L "$target" ] || { [ -e "$target" ] && { [ ! -d "$target" ] || [ -n "$(ls -A -- "$target")" ]; }; }; then
    echo 'VITO_SSH_ERROR: The repository destination is not empty' >&2
    exit 1
fi
git check-ref-format --branch {!! $branch !!} >/dev/null
umask 022
export GIT_TERMINAL_PROMPT=0
parent=$(dirname -- "$target")
mkdir -p -- "$parent"
staging=$(mktemp -d -- "$parent/.vito-clone.XXXXXXXX")
trap 'rm -rf -- "$staging"' EXIT

@if (! empty($usesToken))
git -c credential.https://github.com.helper= -c credential.https://github.com.helper='!f() { if test "$1" = get && test -n "$GIT_HTTP_TOKEN"; then printf "username=x-access-token\npassword=%s\n\n" "$GIT_HTTP_TOKEN"; fi; }; f' clone --branch {!! $branch !!} -- {!! $repo !!} "$staging"
@else
git clone --branch {!! $branch !!} -- {!! $repo !!} "$staging"
@endif

cd "$staging"
if ! git symbolic-ref --quiet HEAD | grep -Fxq -- "refs/heads/"{!! $branch !!}; then
    echo 'VITO_SSH_ERROR: The requested branch was not checked out' >&2
    exit 1
fi
@if (! empty($usesToken))
git config --local --add credential.https://github.com.helper ''
git config --local --add credential.https://github.com.helper '!f() { if test "$1" = get && test -n "$GIT_HTTP_TOKEN"; then printf "username=x-access-token\npassword=%s\n\n" "$GIT_HTTP_TOKEN"; fi; }; f'
@endif


chmod 755 -- "$staging"
cd "$parent"
if [ -d "$target" ]; then
    rmdir -- "$target"
fi
mv -nT -- "$staging" "$target"
test ! -d "$staging"
