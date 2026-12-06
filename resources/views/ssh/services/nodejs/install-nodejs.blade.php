NODE_VERSION={{ $version }}
set -o pipefail

sudo apt-get update

NODESOURCE_KEY=$(mktemp)
trap 'rm -f "$NODESOURCE_KEY"' EXIT
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --batch --dearmor > "$NODESOURCE_KEY"
sudo install -m 0644 "$NODESOURCE_KEY" /usr/share/keyrings/nodesource.gpg

echo "deb [signed-by=/usr/share/keyrings/nodesource.gpg] https://deb.nodesource.com/node_$NODE_VERSION.x nodistro main" | sudo tee /etc/apt/sources.list.d/nodesource.list

sudo apt-get update
sudo apt-get install -y nodejs

node -v
npm -v
