sudo -H bash -se <<'VITO_RUST'
set -u
umask 022

prefix=/opt/vito-rust
service_id={{ (int) $serviceId }}
tools=(rustc cargo rustdoc)

owns_installation() {
    [[ -d "$prefix" && ! -L "$prefix" && -O "$prefix" &&
        -f "$prefix/.vito-service" && ! -L "$prefix/.vito-service" && -O "$prefix/.vito-service" &&
        $(cat "$prefix/.vito-service") == "$service_id" ]]
}

owns_link() {
    [[ -L "/usr/local/bin/$1" && $(readlink "/usr/local/bin/$1") == "$prefix/bin/$1" ]]
}

@if ($install)
if [[ -e "$prefix" || -L "$prefix" ]] && ! owns_installation; then
    echo 'The Rust installation directory is already in use.' >&2
    exit 1
fi

for tool in "${tools[@]}"; do
    if owns_installation && owns_link "$tool"; then
        continue
    fi

    if [[ -e "/usr/local/bin/$tool" || -L "/usr/local/bin/$tool" ]] || type -P "$tool" >/dev/null; then
        echo "An existing $tool executable conflicts with the Rust installation." >&2
        exit 1
    fi
done

if ! owns_installation; then
    if ! command -v cc >/dev/null; then
        echo 'Rust requires a C linker. Install the system build tools and retry.' >&2
        exit 1
    fi

    stage=$(mktemp -d /opt/.vito-rust.XXXXXXXX)
    trap 'rm -rf -- "$stage"' EXIT
    cd "$stage"

    export RUSTUP_HOME="$stage/rustup"
    export CARGO_HOME="$stage/cargo"
    curl --proto '=https' --tlsv1.2 -fsSL https://sh.rustup.rs -o rustup-init.sh
    sh rustup-init.sh -y --no-modify-path --profile minimal --default-toolchain stable

    compiler=$("$CARGO_HOME/bin/rustup" which --toolchain stable rustc)
    toolchain=${compiler%/bin/rustc}
    "$toolchain/bin/cargo" --version
    printf 'fn main() {}\n' > check.rs
    if ! "$compiler" check.rs; then
        echo 'Rust could not compile a program. Verify the system build tools and retry.' >&2
        exit 1
    fi

    printf '%s\n' "$service_id" > "$toolchain/.vito-service"
    mv -nT -- "$toolchain" "$prefix"
    if [[ -e "$toolchain" ]]; then
        echo 'The Rust installation directory appeared during installation.' >&2
        exit 1
    fi
fi

mkdir -p /usr/local/bin
for tool in "${tools[@]}"; do
    if ! owns_link "$tool"; then
        ln -sT -- "$prefix/bin/$tool" "/usr/local/bin/$tool"
    fi
done

/usr/local/bin/rustc --version
/usr/local/bin/cargo --version
@else
if owns_installation; then
    for tool in "${tools[@]}"; do
        if owns_link "$tool"; then
            rm -- "/usr/local/bin/$tool"
        fi
    done
    rm -rf --one-file-system -- "$prefix"
fi
@endif
VITO_RUST
