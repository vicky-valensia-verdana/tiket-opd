<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOperatorApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return new JsonResponse([
                'message' => 'Anda harus login untuk mengakses rekap.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $user->isOperator()) {
            return new JsonResponse([
                'message' => 'Akses ditolak. Endpoint ini hanya untuk operator.',
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
