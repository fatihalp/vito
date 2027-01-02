NODE_VERSION={{ $version }}
REPLACE_SYSTEM_NODE={{ $replaceSystemNode ? 'yes' : 'no' }}
UPGRADE_FROM={{ $upgradeFrom ?? 0 }}
set -o pipefail

installed_package=$(dpkg-query -W -f='${Version}' nodejs 2>/dev/null || true)
installed_version=${installed_package#*:}
if [[ "$UPGRADE_FROM" != 0 && "$installed_version" != "$UPGRADE_FROM".* && "$installed_version" != "$NODE_VERSION".* ]]; then
  echo "System Node.js is ${installed_package:-not installed}. Expected Node.js $UPGRADE_FROM before upgrading to $NODE_VERSION." >&2
  exit 1
fi
if [[ -n "$installed_version" && "$installed_version" != "$NODE_VERSION".* && "$UPGRADE_FROM" == 0 && "$REPLACE_SYSTEM_NODE" != yes ]]; then
  echo "System Node.js $installed_package is installed. Confirm replacement before installing Node.js $NODE_VERSION." >&2
  exit 1
fi

NODESOURCE_KEY=$(mktemp)
trap 'rm -f "$NODESOURCE_KEY"' EXIT
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --batch --dearmor > "$NODESOURCE_KEY"
sudo install -m 0644 "$NODESOURCE_KEY" /usr/share/keyrings/nodesource.gpg

echo "deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_$NODE_VERSION.x nodistro main" | sudo tee /etc/apt/sources.list.d/nodesource.list

sudo apt-get update
package_version=$(apt-cache madison nodejs | awk -F '|' -v major="$NODE_VERSION" '
  $3 ~ "^[[:space:]]*https://deb[.]nodesource[.]com/node_" major "[.]x/?[[:space:]]" {
    gsub(/[[:space:]]/, "", $2)
    version = $2
    sub(/^[0-9]+:/, "", version)
    if (index(version, major ".") == 1 && !selected) selected = $2
  }
  END { print selected }
')
if [[ -z "$package_version" ]]; then
  echo "No NodeSource package for Node.js $NODE_VERSION is available for $(dpkg --print-architecture)." >&2
  exit 1
fi

apt_options=(--no-remove)
if [[ "$REPLACE_SYSTEM_NODE" == yes && -n "$installed_package" ]] && dpkg --compare-versions "$installed_package" gt "$package_version"; then
  apt_options+=(--allow-downgrades)
fi
sudo DEBIAN_FRONTEND=noninteractive apt-get -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" install -y "${apt_options[@]}" "nodejs=$package_version"

node_version=$(/usr/bin/node -p process.versions.node)
if [[ "$node_version" != "$NODE_VERSION".* ]]; then
  echo "Expected Node.js $NODE_VERSION, found $node_version at /usr/bin/node." >&2
  exit 1
fi
echo "Node.js $node_version"
/usr/bin/node /usr/bin/npm --version
