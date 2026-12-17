<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanRsvp
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || (!$user->isStudent() && !$user->isFaculty())) {
            return response()->json([
                'success' => false,
                'message' => 'Student or faculty access required to RSVP.',
            ], 403);
        }

        return $next($request);
    }
}