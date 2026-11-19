<?php

namespace App\Http\Middleware;

use App\Models\Auth\AccessToken;
use App\Models\User;
use App\Support\Auth\MenuAccess;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menolak request (403) kalau grup aktif user tidak punya hak ke menu endpoint ini.
 *
 * Dipakai di routes/api.php, di dalam grup auth:sanctum:
 *
 *     Route::middleware('menu:masterdata/kamar/')->group(function () {
 *         Route::apiResource('rooms', RoomController::class);
 *     });
 *
 * Beberapa menu dipisah koma; cukup salah satu yang diizinkan:
 *     ->middleware('menu:masterdata/kamar/,masterdata/bed/')
 */
final class EnsureMenuAccess
{
    public function __construct(private readonly MenuAccess $menuAccess) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws AuthorizationException
     */
    public function handle(Request $request, Closure $next, string ...$links): Response
    {
        if ($links === []) {
            throw new LogicException('Middleware menu butuh minimal satu link_modul, mis. menu:masterdata/kamar/.');
        }

        $user = $request->user();

        if (! $user instanceof User) {
            throw new LogicException('Middleware menu harus dipasang di dalam grup auth:sanctum.');
        }

        $token = $user->currentAccessToken();
        $groupId = $token instanceof AccessToken ? $token->active_group_id : null;

        if (! $this->menuAccess->allows($user, $groupId, $links)) {
            throw new AuthorizationException('Grup aktif Anda tidak punya akses ke menu ini.');
        }

        return $next($request);
    }
}
