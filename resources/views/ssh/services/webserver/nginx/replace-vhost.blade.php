vhost={!! escapeshellarg($path) !!}
staged={!! escapeshellarg($stagedPath) !!}
nginx_status=''
@if ($currentHash === null)
sudo touch -- "$vhost"
@else
if [ "$(sudo sha256sum "$vhost" | cut -d ' ' -f 1)" != {!! escapeshellarg($currentHash) !!} ]; then
    sudo rm -f -- "$staged"
    echo {{ \App\Services\Webserver\Nginx::VHOST_CHANGED }}
    exit 0
fi
@endif
backup="$(sudo mktemp /etc/nginx/.vito-vhost-backup-XXXXXXXX)"
sudo cp -- "$vhost" "$backup"
finish() {
    if [ "$nginx_status" != {{ \App\Services\Webserver\Nginx::CONFIG_ACCEPTED }} ]; then
        sudo cp -- "$backup" "$vhost"
    fi
    sudo rm -f -- "$backup" "$staged"
}
trap finish EXIT
trap 'exit 1' HUP INT TERM PIPE
sudo cp -- "$staged" "$vhost"
@include('ssh.services.webserver.nginx.check-config', ['reload' => true])
printf '%s\n%s\n' "$nginx_status" "$nginx_output"
