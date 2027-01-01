if command -v mise &> /dev/null; then
@if ($minimumVersion !== null)
    MISE_VERSION=$(dpkg-query -W -f='${Version}' mise 2>/dev/null || true)
    if [ -z "$MISE_VERSION" ] || dpkg --compare-versions "$MISE_VERSION" ge {!! escapeshellarg($minimumVersion) !!} || [ -n "$(apt-mark showhold mise 2>/dev/null)" ]; then
@endif
    echo "Mise is already installed"
    mise --version
    exit 0
@if ($minimumVersion !== null)
    fi
    echo "Mise $MISE_VERSION is older than "{!! escapeshellarg($minimumVersion) !!}", upgrading it"
@endif
fi

sudo apt update -y && sudo DEBIAN_FRONTEND=noninteractive apt -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" install -y curl gpg
sudo install -dm 755 /etc/apt/keyrings
curl -fsSL https://mise.jdx.dev/gpg-key.pub | gpg --dearmor | sudo tee /etc/apt/keyrings/mise-archive-keyring.gpg 1> /dev/null
ARCH=$(dpkg --print-architecture)
echo "deb [signed-by=/etc/apt/keyrings/mise-archive-keyring.gpg arch=${ARCH}] https://mise.jdx.dev/deb stable main" | sudo tee /etc/apt/sources.list.d/mise.list
sudo apt update
sudo DEBIAN_FRONTEND=noninteractive apt -o Dpkg::Options::="--force-confdef" -o Dpkg::Options::="--force-confold" install -y mise

mise --version
echo "Mise installed successfully"
