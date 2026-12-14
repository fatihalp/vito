directory={!! escapeshellarg($path) !!}
test -d "$directory"
test "$(realpath "$directory")" = "$directory"
timeout -k 3s 45s nice -n 15 du -skx -- "$directory"
