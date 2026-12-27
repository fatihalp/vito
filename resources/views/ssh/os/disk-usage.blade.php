set -o pipefail
directory={!! escapeshellarg($path) !!}

largest() {
    { sudo timeout -k 5s 240s nice -n 15 "$@" 2>/dev/null | sort -rh | sed -n '1,{{ $limit + 1 }}p'; } || [ $? -lt 124 ]
}

echo "===FOLDERS==="
largest du -xhd 1 --exclude=/proc --exclude=/sys --exclude=/dev --exclude=/run "$directory"
echo "===FILES==="
files=$(largest find "$directory" -xdev -type f -size +10M -exec du -h {} +)
if [ -z "$files" ]; then
    files=$(largest find "$directory" -xdev -type f -exec du -h {} +)
fi
echo "$files"
