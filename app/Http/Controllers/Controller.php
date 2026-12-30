<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

abstract class Controller
{
    /**
     * ตรวจสิทธิ์ผ่าน Policy โดยอ้างอิงผู้ใช้จาก Guard 'admin' โดยตรง (ป้องกันสับสน Guard)
     */
    protected function authorizeAdmin(string $ability, mixed $arguments = []): void
    {
        Gate::forUser(auth('admin')->user())->authorize($ability, $arguments);
    }

    /**
     * @param  array<string, mixed>  $jsonPayload
     * @param  array<string, mixed>  $routeParams
     */
    protected function respondAction(
        Request $request,
        string $message,
        array $jsonPayload = [],
        ?string $redirectRoute = null,
        array $routeParams = [],
        int $status = 200,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'ok' => true,
                'message' => $message,
            ], $jsonPayload), $status);
        }

        return ($redirectRoute !== null
            ? redirect()->route($redirectRoute, $routeParams)
            : back())
            ->with('status', $message);
    }
}
