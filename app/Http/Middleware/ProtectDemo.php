<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProtectDemo
{
    /**
     * Ask for the demo credentials when a demo password is set, and keep every page out of search engines.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $password = (string) config('app.demo.password');

        if (
            $password === ''
            || app()->runningUnitTests()
        ) {
            return $next($request);
        }

        if (! $this->hasDemoCredentials($request, $password)) {
            return response('Unauthorized.', 401, ['WWW-Authenticate' => 'Basic realm="Demo", charset="UTF-8"']);
        }

        $response = $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    /**
     * Whether the request carries the configured demo username and password.
     */
    protected function hasDemoCredentials(Request $request, string $password): bool
    {
        return hash_equals((string) config('app.demo.username'), (string) $request->getUser())
            && hash_equals($password, (string) $request->getPassword());
    }
}
