<?php

namespace App\Http\Middleware;

use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SyncEventStatus
{
    /**
     * Menyesuaikan status event (pendaftaran dibuka / berlangsung / selesai) dengan tanggal hari ini.
     * Dijalankan paling banyak sekali per menit agar tidak membebani database.
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (Cache::add('events:status-sync', true, 60)) {
                Event::syncStatuses();
            }
        } catch (\Throwable $e) {
            Event::syncStatuses();
        }

        return $next($request);
    }
}
