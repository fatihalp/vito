sudo -n -H -- /bin/bash -e <<'VITO_COMPOSER'
export PATH=/usr/sbin:/usr/bin:/sbin:/bin
cd /

composer_path=/usr/local/bin/composer
if [[ ! -e "$composer_path" && ! -L "$composer_path" ]]; then
    composer_path=/usr/bin/composer
fi

if [[ ! -f "$composer_path" ]]; then
    echo 'No system Composer installation was found. For Composer installed by Vito for an isolated user, open the site Tooling page and choose Update next to Composer.' >&2
    exit 1
fi

composer=$(realpath -e "$composer_path")
case "$composer" in
    /usr/local/bin/composer|/usr/local/bin/composer.phar|/usr/bin/composer) ;;
    *)
        echo 'Composer points outside the supported system locations.' >&2
        exit 1
        ;;
esac

system_paths=(/ /usr /usr/bin)
if [[ "$composer_path" == /usr/local/bin/* || "$composer" == /usr/local/bin/* ]]; then
    system_paths+=(/usr/local /usr/local/bin)
fi
unsafe_paths=$(find "${system_paths[@]}" "$composer" -maxdepth 0 \( ! -user root -o -perm /022 \) -print)
if [[ -n "$unsafe_paths" ]]; then
    echo 'The system Composer binary and its parent directories must be writable only by root.' >&2
    exit 1
fi

if package_owner=$(dpkg-query --search -- "$composer" 2>/dev/null); then
    if [[ "$package_owner" != "composer: $composer" ]]; then
        echo 'The system Composer binary is owned by an unexpected package.' >&2
        exit 1
    fi

    update_dir=$(mktemp -d)
    trap 'rm -rf -- "$update_dir"' EXIT
    guard="$update_dir/check-packages"
    cat > "$guard" <<'VITO_APT_GUARD'
#!/bin/sh
if ! awk '
    NR == 1 && $0 != "VERSION 2" { exit 1 }
    /^$/ { actions = 1; next }
    actions && $1 != "composer" { exit 1 }
    END { if (!actions) exit 1 }
'; then
    echo 'Updating the Composer package would also change other packages. Use the system package update to apply those changes.' >&2
    exit 1
fi
VITO_APT_GUARD
    chmod 700 "$guard"

    apt-get update
    DEBIAN_FRONTEND=noninteractive apt-get --assume-yes --only-upgrade --no-remove --no-install-recommends \
        -o "DPkg::Pre-Install-Pkgs::=$guard" -o "DPkg::Tools::Options::${guard}::Version=2" install composer
    dpkg-query --show --showformat='Composer package version: ${Version}\n' composer
    exit 0
fi

if ! /usr/bin/php -r '
    Phar::loadPhar($argv[1]);
    exit(is_file("phar://".$argv[1]."/src/Composer/Command/SelfUpdateCommand.php") ? 0 : 1);
' "$composer" 2>/dev/null; then
    echo 'Composer must be a standalone PHAR or an APT-managed package, and PHP CLI must be available.' >&2
    exit 1
fi

unset COMPOSER_SELF_UPDATE_TARGET
/usr/bin/php "$composer" self-update --2 --no-interaction --no-plugins --no-scripts --no-ansi
/usr/bin/php "$composer" --version --no-ansi
VITO_COMPOSER
