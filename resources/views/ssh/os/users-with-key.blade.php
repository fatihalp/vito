getent passwd | while IFS=: read -r VITO_USER _ _ _ _ VITO_HOME _; do
    if [ -f "$VITO_HOME/.ssh/authorized_keys" ] && grep -qF -- {!! escapeshellarg($keyBody) !!} "$VITO_HOME/.ssh/authorized_keys"; then
        echo "$VITO_USER"
    fi
done
