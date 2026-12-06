import AppKit
import Darwin

struct SiteConnection {
    let host: String
    let port: Int
    let user: String
    let directory: String

    init?(url: URL) {
        guard let components = URLComponents(url: url, resolvingAgainstBaseURL: false),
              components.scheme == "vito-ssh", components.host == "connect", components.path.isEmpty,
              components.user == nil, components.password == nil, components.port == nil, components.fragment == nil,
              let items = components.queryItems, items.count == 4,
              let host = items.first(where: { $0.name == "host" })?.value, Self.isIPAddress(host),
              let portValue = items.first(where: { $0.name == "port" })?.value,
              let port = Int(portValue), (1...65535).contains(port),
              let user = items.first(where: { $0.name == "user" })?.value,
              user.range(of: "^[A-Za-z0-9_-]+$", options: .regularExpression) == user.startIndex..<user.endIndex,
              let directory = items.first(where: { $0.name == "directory" })?.value,
              directory.hasPrefix("/"), directory != "/", directory.rangeOfCharacter(from: .controlCharacters) == nil else {
            return nil
        }

        self.host = host
        self.port = port
        self.user = user
        self.directory = directory
    }

    var destination: String {
        let address = host.contains(":") ? "[\(host)]" : host
        return "\(user)@\(address):\(port)"
    }

    var command: String {
        let remoteCommand = "cd \(Self.quote(directory)) && exec \"$SHELL\" -i"
        return "/usr/bin/ssh -t -o ForwardAgent=no -p \(port) -l \(Self.quote(user)) -- \(Self.quote(host)) \(Self.quote(remoteCommand))"
    }

    private static func isIPAddress(_ value: String) -> Bool {
        guard !value.contains("\0") else { return false }

        var ipv4 = in_addr()
        var ipv6 = in6_addr()
        return inet_pton(AF_INET, value, &ipv4) == 1 || inet_pton(AF_INET6, value, &ipv6) == 1
    }

    private static func quote(_ value: String) -> String {
        "'" + value.replacingOccurrences(of: "'", with: "'\"'\"'") + "'"
    }
}

final class VitoSSH: NSObject, NSApplicationDelegate {
    func application(_ application: NSApplication, open urls: [URL]) {
        guard urls.count == 1, let url = urls.first, let connection = SiteConnection(url: url) else {
            showMessage("Invalid SSH link", "Open a site from the SSH button in Vito.")
            return
        }

        let defaults = UserDefaults.standard
        let trustedDestinations = defaults.stringArray(forKey: "TrustedDestinations") ?? []
        let isTrusted = trustedDestinations.contains(connection.destination)
        guard isTrusted || confirm(connection) else { return }

        let command = connection.command
            .replacingOccurrences(of: "\\", with: "\\\\")
            .replacingOccurrences(of: "\"", with: "\\\"")
        let script = NSAppleScript(source: """
            tell application id "com.apple.Terminal"
                do script "\(command)"
                activate
            end tell
            """)

        var error: NSDictionary?
        script?.executeAndReturnError(&error)
        if script == nil || error != nil {
            showMessage("Could not open Terminal", "Allow Vito SSH to control Terminal in System Settings under Privacy & Security → Automation.")
        } else if !isTrusted {
            defaults.set(trustedDestinations + [connection.destination], forKey: "TrustedDestinations")
        }
    }

    private func confirm(_ connection: SiteConnection) -> Bool {
        let alert = NSAlert()
        alert.messageText = "Open SSH connection?"
        alert.informativeText = "\(connection.destination)\n\(connection.directory)"
        alert.addButton(withTitle: "Cancel")
        alert.addButton(withTitle: "Trust and Connect")
        NSApp.activate(ignoringOtherApps: true)
        return alert.runModal() == .alertSecondButtonReturn
    }

    private func showMessage(_ title: String, _ message: String) {
        let alert = NSAlert()
        alert.messageText = title
        alert.informativeText = message
        NSApp.activate(ignoringOtherApps: true)
        alert.runModal()
    }
}

let app = NSApplication.shared
let delegate = VitoSSH()
app.delegate = delegate
app.run()
