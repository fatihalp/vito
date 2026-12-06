#!/bin/bash
set -eu

if [[ "$(uname -s)" != Darwin ]]; then
    echo 'Vito SSH can only be installed on macOS.' >&2
    exit 1
fi

source_directory=$(cd "$(dirname "$0")" && pwd)
applications_directory="$HOME/Applications"
destination="$applications_directory/Vito SSH.app"

register_handler() {
    codesign --verify -R='identifier "com.vitodeploy.ssh"' "$destination"
    /System/Library/Frameworks/CoreServices.framework/Frameworks/LaunchServices.framework/Support/lsregister -f "$destination"
    swift - "$destination" <<'SWIFT'
import AppKit

let application = URL(fileURLWithPath: CommandLine.arguments[1], isDirectory: true)
let scheme = "vito-ssh"
let link = URL(string: "vito-ssh://connect")!

NSWorkspace.shared.setDefaultApplication(at: application, toOpenURLsWithScheme: scheme) { error in
    if let error {
        FileHandle.standardError.write(Data("Could not register Vito SSH: \(error.localizedDescription)\n".utf8))
        exit(1)
    }

    guard NSWorkspace.shared.urlForApplication(toOpen: link)?.path == application.path else {
        FileHandle.standardError.write(Data("macOS did not select Vito SSH as the URL handler.\n".utf8))
        exit(1)
    }

    print("Registered Vito SSH for vito-ssh:// links.")
    exit(0)
}
RunLoop.main.run()
SWIFT
}

mkdir -p "$applications_directory"
if [[ -L "$destination" ]]; then
    echo "Vito SSH cannot register a symbolic link at $destination." >&2
    exit 1
elif [[ -e "$destination" ]]; then
    register_handler
    exit 0
fi

staging_directory=$(mktemp -d "$applications_directory/.vito-ssh.XXXXXX")
bundle="$staging_directory/Vito SSH.app"
mkdir -p "$bundle/Contents/MacOS"

cleanup() {
    for file in "$bundle/Contents/MacOS/VitoSSH" "$bundle/Contents/Info.plist" "$bundle/Contents/_CodeSignature/CodeResources"; do
        if [[ -f "$file" ]]; then
            unlink "$file"
        fi
    done
    if [[ -d "$bundle/Contents/_CodeSignature" ]]; then
        rmdir "$bundle/Contents/_CodeSignature"
    fi
    if [[ -d "$bundle" ]]; then
        rmdir "$bundle/Contents/MacOS" "$bundle/Contents" "$bundle"
    fi
    rmdir "$staging_directory"
}
trap cleanup EXIT

swiftc "$source_directory/main.swift" -o "$bundle/Contents/MacOS/VitoSSH"
cat > "$bundle/Contents/Info.plist" <<'PLIST'
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>CFBundleIdentifier</key><string>com.vitodeploy.ssh</string>
    <key>CFBundleName</key><string>Vito SSH</string>
    <key>CFBundleExecutable</key><string>VitoSSH</string>
    <key>CFBundlePackageType</key><string>APPL</string>
    <key>CFBundleVersion</key><string>1</string>
    <key>CFBundleShortVersionString</key><string>1.0</string>
    <key>LSUIElement</key><true/>
    <key>NSAppleEventsUsageDescription</key><string>Open SSH connections in Terminal.</string>
    <key>CFBundleURLTypes</key>
    <array>
        <dict>
            <key>CFBundleTypeRole</key><string>Viewer</string>
            <key>CFBundleURLName</key><string>Vito site SSH</string>
            <key>CFBundleURLSchemes</key><array><string>vito-ssh</string></array>
        </dict>
    </array>
</dict>
</plist>
PLIST

codesign --sign - "$bundle"
mv -n "$bundle" "$applications_directory"
if [[ -d "$bundle" ]]; then
    echo "Vito SSH could not be installed because the destination already exists." >&2
    exit 1
fi
register_handler
echo "Installed Vito SSH at $destination."
