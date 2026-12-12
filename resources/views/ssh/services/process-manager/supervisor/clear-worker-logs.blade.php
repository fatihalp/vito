@if ($reopen)
sudo supervisorctl clear {!! escapeshellarg($process) !!}
@else
log_file={!! escapeshellarg($logFile) !!}
if [ "$(sudo realpath -e -- "$log_file")" != "$log_file" ] || ! sudo test -f "$log_file"; then
    echo 'VITO_SSH_ERROR: Worker log is not a regular file' >&2
    exit 1
fi
sudo truncate --no-create -s 0 -- "$log_file"
@endif
