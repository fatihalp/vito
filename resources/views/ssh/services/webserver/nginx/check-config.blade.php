if ! nginx_output="$(sudo nginx -t 2>&1)"; then
    nginx_status={{ \App\Services\Webserver\Nginx::CONFIG_INVALID }}
@if ($reload)
elif ! nginx_output="$(sudo systemctl reload nginx 2>&1)"; then
    nginx_status={{ \App\Services\Webserver\Nginx::RELOAD_FAILED }}
@endif
else
    nginx_status={{ \App\Services\Webserver\Nginx::CONFIG_ACCEPTED }}
fi
