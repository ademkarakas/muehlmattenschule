<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\LegacyRedirectResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LegacyRedirectController extends Controller
{
    public function __construct(
        private readonly LegacyRedirectResolver $resolver,
    ) {}

    /**
     * Löst alte WordPress-URLs (Seiten, Kategorien, Uploads, Datumsarchive, Einzelbeiträge)
     * per HTTP 301 auf oder liefert andernfalls regulär HTTP 404 zurück.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $resolved = $this->resolver->resolveFallbackRedirect($request);

        if ($resolved !== null) {
            return redirect($resolved['target'], $resolved['status']);
        }

        abort(404);
    }
}
