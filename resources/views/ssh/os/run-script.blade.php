@if (! empty($pidFile))
__vito_pid_file={!! escapeshellarg($pidFile) !!}
mkdir -p "$(dirname "$__vito_pid_file")"
__vito_start_time=$(sed 's/.*) //' "/proc/$$/stat" 2>/dev/null | awk '{print $20}' || echo '')
printf '%s %s\n' "$$" "$__vito_start_time" > "$__vito_pid_file"
@endif
__vito_finish() {
    local status=$?
    set +e
    trap - DEBUG
@if (! empty($pidFile))
    rm -f "${__vito_pid_file:-}"
@endif
    local lineage=" " ancestor=$$ leftovers="" pid
    while [ -n "$ancestor" ] && [ "$ancestor" -gt 1 ]; do
        lineage+="$ancestor "
        ancestor=$(sed 's/.*) //' "/proc/$ancestor/stat" 2>/dev/null | awk '{print $2}')
    done
    for pid in $(ls /proc | grep -E '^[0-9]+$'); do
        if [[ "$lineage" != *" $pid "* ]] && { [ /proc/$pid/fd/1 -ef /proc/$$/fd/1 ] || [ /proc/$pid/fd/2 -ef /proc/$$/fd/1 ]; } 2>/dev/null; then
            leftovers+=" $(cat /proc/$pid/comm 2>/dev/null)($pid)"
        fi
    done
    if [ -n "$leftovers" ]; then
        echo "WARNING: Background processes are still attached to this script's output:$leftovers. Redirect their output (</dev/null >/dev/null 2>&1) or run them as a worker; they may stop when Vito closes the connection."
    fi
    echo "::vito-done::{{ $doneMarker }}::$status"
}
trap __vito_finish EXIT
if ! cd {{ $path }}; then
    echo 'VITO_SSH_ERROR' && exit 1
fi

@if ($stepGroup)
__vito_step=0
trap 'if [ -n "${__vito_offset:-}" ] && [ "$((LINENO - __vito_offset))" -gt 0 ] && [ "$((LINENO - __vito_offset))" != "$__vito_step" ]; then __vito_step=$((LINENO - __vito_offset)); echo "::vito-step::{{ $stepGroup }}::$__vito_step::${EPOCHREALTIME}"; fi' DEBUG
__vito_offset=$LINENO
@endif
{!! $script !!}
