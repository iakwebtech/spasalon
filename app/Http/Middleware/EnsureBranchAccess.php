<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBranchAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->hasGlobalBranchAccess()) {
            return $next($request);
        }

        $requestedBranchId = $request->header('X-Branch-Id')
            ?? $request->input('branch_id')
            ?? $request->route('branch')?->id
            ?? $request->route('branch');

        if ($requestedBranchId !== null && $requestedBranchId !== '') {
            $branchId = (int) $requestedBranchId;
            if (! $user->canAccessBranch($branchId)) {
                return response()->json([
                    'message' => 'Forbidden: You do not have access to this branch.',
                ], 403);
            }
        }

        return $next($request);
    }
}
