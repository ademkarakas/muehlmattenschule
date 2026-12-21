<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\LegacyRedirectResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LegacyRedirectMiddleware
{
    public function __construct(
        private readonly LegacyRedirectResolver $resolver,
    ) {}

    /**
     * Fängt alte WordPress-Query-URLs (/?p=ID, /?page_id=ID) sowie /wp-content/uploads/...-Pfade
     * frühzeitig ab, ohne reguläre Routen durch zusätzliche Datenbankabfragen zu verlangsamen.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $path = ltrim($request->getPathInfo(), '/');

        // 1. WordPress-ID-Links auf der Startseite (/?p=ID oder /?page_id=ID)
        if ($path === '' && ($request->query->has('p') || $request->query->has('page_id'))) {
            $resolved = $this->resolver->resolveQueryRedirect($request);
            if ($resolved !== null) {
                return redirect($resolved['target'], $resolved['status']);
            }
        }

        // 2. Alte WordPress-Upload-Dateien (/wp-content/uploads/...)
        if (str_starts_with(strtolower($path), 'wp-content/uploads/')) {
            $resolved = $this->resolver->resolveUploadRedirect($request);
            if ($resolved !== null) {
                return redirect($resolved['target'], $resolved['status']);
            }
        }

        $response = $next($request);

        // 3. Falls eine parametrisierte Route (z. B. /{section}/{slug}) HTTP 404 liefert,
        // prüfen wir die Alt-URL-Zuordnung (z. B. /konzepte-projekte/leitbild-2).
        if ($response->getStatusCode() === 404 && ! str_starts_with(strtolower($path), 'admin')) {
            $resolved = $this->resolver->resolveFallbackRedirect($request);
            if ($resolved !== null) {
                return redirect($resolved['target'], $resolved['status']);
            }
        }

        return $response;
    }
}
