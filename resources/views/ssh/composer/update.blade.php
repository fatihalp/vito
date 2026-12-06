sudo -n -H -- /bin/bash -e <<'VITO_COMPOSER'
cd /
composer=/usr/local/bin/composer

if [[ ! -f "$composer" || "$(realpath -e "$composer")" != "$composer" ]]; then
    echo 'No supported system Composer installation was found. Use the package manager for a distribution-managed Composer.' >&2
    exit 1
fi

unsafe_paths=$(find / /usr /usr/local /usr/local/bin "$composer" -maxdepth 0 \( ! -user root -o -perm /022 \) -print)
if [[ -n "$unsafe_paths" ]]; then
    echo 'The system Composer binary and its parent directories must be owned and writable only by root.' >&2
    exit 1
fi

if ! /usr/bin/php -r '
    Phar::loadPhar($argv[1]);
    exit(is_file("phar://".$argv[1]."/src/Composer/Command/SelfUpdateCommand.php") ? 0 : 1);
' "$composer" 2>/dev/null; then
    echo 'Composer must be a standalone PHAR and PHP CLI must be available.' >&2
    exit 1
fi

unset COMPOSER_SELF_UPDATE_TARGET
/usr/bin/php "$composer" self-update --2 --no-interaction --no-plugins --no-scripts --no-ansi
/usr/bin/php "$composer" --version --no-ansi
VITO_COMPOSER
