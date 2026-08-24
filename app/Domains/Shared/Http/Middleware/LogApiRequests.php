<?php

namespace App\Domains\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Completes CLAUDE.md #34's named log channels - the 'api' channel
 * (config/logging.php) existed but nothing wrote to it until this.
 * Deliberately a request-logging middleware rather than a call inside
 * each API controller action, unlike 'security'/'payment'/'loan' -
 * every API request is worth a line, including ones that never reach a
 * controller at all (a 401 from auth:sanctum, a 429 from throttle:api,
 * a 422 from a FormRequest), and a middleware is the one place that's
 * naturally true for all of them without duplicating the same call into
 * every current and future API controller.
 *
 * Logging happens in terminate(), not at the end of handle() - a
 * request that throws (any of the cases above) never returns a Response
 * back through $next($request) inside handle() at all; the exception
 * unwinds straight past every middleware's handle() to
 * HttpKernel::handle()'s own top-level try/catch, which converts it to
 * a Response before public/index.php calls $kernel->terminate($request,
 * $response) separately - terminate() is the one place in the whole
 * middleware pipeline guaranteed to see the REAL final status code
 * regardless of whether the request threw. Caught by a test that
 * genuinely failed against the handle()-only version before this fix,
 * not assumed correct.
 */
class LogApiRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        Log::channel('api')->info('API request', [
            'method' => $request->method(),
            'path' => $request->path(),
            'status' => $response->getStatusCode(),
            'user_id' => $request->user()?->id,
            'ip' => $request->ip(),
        ]);
    }
}
