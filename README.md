<p align="center">
    <img alt="VitoDeploy" src="https://github.com/user-attachments/assets/f477ab88-8e1c-474e-8238-bf5892b2840f">
    <p align="center">
        <a href="https://github.com/vitodeploy/vito/actions"><img alt="GitHub Workflow Status" src="https://github.com/vitodeploy/vito/workflows/tests/badge.svg"></a>
    </p>
</p>

------

## About Vito

Vito is a self-hosted web application that helps you manage your servers and deploy your PHP applications into
production servers without a hassle.

## Quick Start

```sh
bash <(curl -Ls https://raw.githubusercontent.com/vitodeploy/vito/4.x/scripts/install.sh)
```

## Updating Vito

Before updating, back up `/home/vito/vito/storage` and `/home/vito/vito/.env`. The storage folder holds the SSH keys of
your servers in `app/key-pairs`; the database backup does not contain them.

For a standard VPS installation, connect over SSH as the `vito` user, not `root`, and run the bundled updater:

```sh
cd /home/vito/vito
bash scripts/update.sh
```

The updater switches to the latest stable release, installs production Composer dependencies, runs database
migrations, rebuilds Laravel caches, restarts the queue and WebSocket workers, and runs post-update tasks. It also
discards local changes in the Vito directory, so preserve any intentional customization before running it.

The updater also moves the panel from PHP 8.4 to 8.5. If you update the panel in another way, run this once as the
`vito` user. It returns to PHP 8.4 by itself when a step fails:

```sh
cd /home/vito/vito
bash scripts/upgrade-php.sh
```

## Features

- Provisions and Manages the server
- Easy database management, Supports PostgreSQL
- Deploy your PHP applications such as Laravel
- Manage your server's firewall
- Supports Custom and Letsencrypt SSL
- Uses supervisor to handle queues
- Manages server's services
- Deploy your SSH Keys to the server
- Create and Manage cron jobs on the server
- Plugins
- Export and Import
- Domains and DNS Management

## Open site SSH in macOS Terminal

Open **SSH** next to the site selector. The first-use guide lets you copy the SSH command or download the macOS launcher installer. The installer uses the Swift compiler from Xcode or the Xcode Command Line Tools.

After installation, choose **Open Terminal**. Allow Vito SSH to open Terminal and confirm the SSH destination on first use. Terminal uses your local SSH keys and starts the session in the site directory. You can also choose to open Terminal directly from this browser on future visits.

If Chrome reports that `vito-ssh` has no registered handler, rerun the installer on the Mac where Chrome is running. You can also run `bash scripts/macos-ssh/install.sh` from a Vito checkout on that Mac.

## Modern Deployment Default Scripts

When [Modern Deployment](https://vitodeploy.com/docs/sites/modern-deployment) (zero-downtime deployments with
rollback support) is enabled on a standard Laravel site, Vito seeds the **Build** and **Pre-flight** scripts with
the following defaults:

Build script — builds resources before the release is swapped in:

```sh
composer install --no-interaction --prefer-dist --optimize-autoloader

npm ci
npm run build
```

Pre-flight script — runs right before the release goes live:

```sh
php artisan migrate --force

php artisan optimize:clear
php artisan optimize
```

Both scripts are fully editable per site from the Application page.

## Useful Links

- [Documentation](https://vitodeploy.com)
- [Install on Server](https://vitodeploy.com/getting-started/installation.html#install-on-vps)
- [Roadmap](https://github.com/orgs/vitodeploy/projects/5)
- [Discord](https://discord.gg/uZeeHZZnm5)

## Credits

- Laravel
- InertiaJS
- ReactJS
- Shadcn UI
- PHPSecLib
- Pest
- Tailwindcss
- Vite
- Prettier
- Spatie
- Tightenco
- InertiaTables (Forjedio)

## Powered by

[![JetBrains logo.](https://resources.jetbrains.com/storage/products/company/brand/logos/jetbrains.svg)](https://jb.gg/OpenSource)
