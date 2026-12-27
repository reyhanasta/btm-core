<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogUserActivity
{
    /** @var list<string> */
    private const MUTATING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /** @var list<string> */
    private const IGNORED_ROUTES = ['logout'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Catat setiap request mutasi dari pengguna yang sudah login sebagai baseline audit.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $response = $next($request);

        if ($user === null || ! in_array($request->method(), self::MUTATING_METHODS, true)) {
            return $response;
        }

        $routeName = $request->route()?->getName();

        if (is_string($routeName) && in_array($routeName, self::IGNORED_ROUTES, true)) {
            return $response;
        }

        try {
            $this->audit->record(
                event: is_string($routeName) && $routeName !== '' ? $routeName : 'http.request',
                description: sprintf(
                    '%s %s (%d)',
                    $request->method(),
                    '/'.ltrim($request->path(), '/'),
                    $response->getStatusCode(),
                ),
                properties: [
                    'route' => $routeName,
                    'controller' => $request->route()?->getActionName(),
                    'status_code' => $response->getStatusCode(),
                    'input' => $this->audit->sanitize($request->except(['_token', '_method'])),
                ],
                logName: 'http',
                causer: $user,
            );
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat log aktivitas request.', [
                'route' => $routeName,
                'exception' => $e->getMessage(),
            ]);
        }

        return $response;
    }
}
