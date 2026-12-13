<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AttachCorrelationId
{
    public const HEADER = 'X-Correlation-ID';

    public const CONTEXT_KEY = 'correlation_id';

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = $this->resolveCorrelationId($request);

        Context::add(self::CONTEXT_KEY, $correlationId);

        $response = $next($request);
        $response->headers->set(self::HEADER, $correlationId);

        return $response;
    }

    private function resolveCorrelationId(Request $request): string
    {
        $candidate = $request->header(self::HEADER);

        if (is_string($candidate) && preg_match('/^[A-Za-z0-9._-]{1,128}$/', $candidate) === 1) {
            return $candidate;
        }

        return (string) Str::uuid();
    }
}
