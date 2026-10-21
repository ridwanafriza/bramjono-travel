<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga route berbasis role, dipakai: Route::middleware('role:superadmin').
 * Role user ada di kolom `role` tabel ms_users
 * (customer | administrator | superadmin).
 */
class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     * @param  string  ...$roles  role yang diizinkan, mis. role:superadmin,administrator
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        // 'admin' dianggap sama dengan 'administrator' (legacy dari halaman statis)
        $allowed = $roles === []
            ? true
            : collect($roles)
                ->flatMap(fn (string $role) => $role === 'administrator' ? ['administrator', 'admin'] : [$role])
                ->contains($user->role);

        if (! $allowed) {
            abort(403, 'Maaf, halaman ini hanya untuk '.implode(' / ', $roles).'.');
        }

        return $next($request);
    }
}
