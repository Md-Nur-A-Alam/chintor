<?php

namespace App\Http\Middleware;

use App\Services\SiteFeatures;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware "feature:<name>": a switched-off website part answers
 * 404, as if it did not exist (see App\Services\SiteFeatures).
 */
class EnsureFeatureEnabled
{
    public function __construct(private readonly SiteFeatures $features) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless($this->features->enabled($feature), 404);

        return $next($request);
    }
}
