import installer from '../../../scripts/macos-ssh/install.sh?raw';
import source from '../../../scripts/macos-ssh/main.swift?raw';

export const sshInstallerFilename = 'install-vito-ssh.sh';

const script = `#!/bin/bash
set -eu
installer_files=$(mktemp -d)
trap 'unlink "$installer_files/install.sh"; unlink "$installer_files/main.swift"; rmdir "$installer_files"' EXIT
cat > "$installer_files/install.sh" <<'VITO_SSH_INSTALL_SCRIPT'
${installer.trimEnd()}
VITO_SSH_INSTALL_SCRIPT
cat > "$installer_files/main.swift" <<'VITO_SSH_SWIFT_SOURCE'
${source.trimEnd()}
VITO_SSH_SWIFT_SOURCE
bash "$installer_files/install.sh"
`;

export const sshInstallerUrl = `data:text/plain;charset=utf-8,${encodeURIComponent(script)}`;
