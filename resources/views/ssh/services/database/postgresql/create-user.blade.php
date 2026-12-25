if ! sudo -u postgres psql -v ON_ERROR_STOP=1 <<'EOSQL'
CREATE ROLE "{{ $username }}" WITH LOGIN PASSWORD '{{ $password }}';
EOSQL
then
    echo 'VITO_SSH_ERROR' && exit 1
fi

echo "User {{ $username }} created"
