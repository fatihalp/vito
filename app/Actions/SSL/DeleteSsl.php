<?php

namespace App\Actions\SSL;

use App\Enums\SslStatus;
use App\Jobs\SSL\DeleteSslJob;
use App\Models\ServerLog;
use App\Models\Ssl;
use Illuminate\Validation\ValidationException;

class DeleteSsl
{
    
    public function delete(Ssl $ssl): void
    {
        $this->ensureNotInUse($ssl);

        $ssl->status = SslStatus::DELETING;
        $ssl->log_id = ServerLog::log($ssl->server, 'delete-server-ssl', '')->id;
        $ssl->save();

        dispatch(new DeleteSslJob($ssl->server, $ssl))->onQueue('ssh');
    }

    private function ensureNotInUse(Ssl $ssl): void
    {
        $hostedDomains = $ssl->hostedDomains()->with('site')->get();

        if ($hostedDomains->isEmpty()) {
            return;
        }

        $siteUsages = $hostedDomains->groupBy(fn ($hd) => $hd->site->domain)
            ->map(fn ($domains, $siteDomain) => $siteDomain.' (Domain(s): '.$domains->pluck('domain')->implode(', ').')')
            ->values()
            ->implode(', ');

        throw ValidationException::withMessages([
            'ssl' => 'Currently in use on the following site(s): '.$siteUsages.'. Remove the references to delete this certificate.',
        ]);
    }
}
