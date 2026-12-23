@include('ssh.services.webserver.nginx.check-config', ['reload' => $reload])
printf '%s\n%s\n' "$nginx_status" "$nginx_output"
