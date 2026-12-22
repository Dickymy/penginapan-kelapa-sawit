<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MemberTabResponseHeaders
{
    /**
     * Ensure browser & proxy caches never confuse full SSR HTML with
     * JSON fragment responses served on the same member tab URL.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $existingVary = array_filter(array_map(
            'trim',
            explode(',', (string) $response->headers->get('Vary', ''))
        ));

        foreach (['X-Member-Fragment', 'X-Member-Subtab'] as $varyHeader) {
            if (! in_array($varyHeader, $existingVary, true)) {
                $existingVary[] = $varyHeader;
            }
        }

        $response->headers->set('Vary', implode(', ', $existingVary));

        if ($request->header('X-Member-Fragment') === '1') {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
    }
}
