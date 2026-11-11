<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (!$user->is_active) {
                $userId = $user->id;

                // Bersihkan token agar tidak bisa menerima pesan/notifikasi apapun
                $user->update([
                    'fcm_token' => null,
                    'remember_token' => null,
                ]);

                // Hapus sesi user dari database jika menggunakan database session driver
                try {
                    DB::table('sessions')->where('user_id', $userId)->delete();
                } catch (\Throwable $e) {
                    // Abaikan jika tabel sessions tidak ada / driver lain
                }

                Auth::logout();

                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Akun Anda telah dinonaktifkan. Silakan hubungi Admin.'
                    ], 403);
                }

                return redirect()->route('login')->withErrors([
                    'username' => 'Akun Anda telah dinonaktifkan. Silakan hubungi Admin.',
                ]);
            }
        }

        return $next($request);
    }
}

