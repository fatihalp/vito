if ! cd -- {!! $path !!} 2>/dev/null || [ ! -e .git ]; then
    exit 0
fi

git -c safe.directory="$(pwd -P)" branch --show-current
