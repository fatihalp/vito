if [ "$(ps -o user= -p {{ $pid }} | tr -d ' ')" != {!! escapeshellarg($user) !!} ]; then
    echo {{ \App\Actions\Monitoring\KillProcess::PROCESS_CHANGED }}
    exit 0
fi
sudo kill -9 {{ $pid }}
