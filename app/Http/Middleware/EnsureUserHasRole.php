<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authorization: chỉ cho phép user có role phù hợp đi tiếp.
 *
 * Cách dùng trong routes:  ->middleware('role:admin')
 * Nhiều role:              ->middleware('role:admin,staff')
 *
 * Luôn đặt SAU middleware "auth" (phải biết user là ai trước, rồi mới hỏi được làm gì).
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // First-class callable: UserRole::from(...) tương đương fn ($r) => UserRole::from($r).
        // Role sai chính tả trong routes (vd 'role:admn') sẽ báo lỗi ngay, không âm thầm cho qua.
        $allowedRoles = array_map(UserRole::from(...), $roles);

        // PHP 8.4 array_any(): true nếu user có ÍT NHẤT 1 role trong danh sách.
        $hasAllowedRole = $user !== null
            && array_any($allowedRoles, fn (UserRole $role): bool => $user->hasRole($role));

        // 403 Forbidden: đã đăng nhập nhưng không đủ quyền.
        // (Khác với 401 Unauthenticated: chưa đăng nhập.)
        // abort_unless($hasAllowedRole, Response::HTTP_FORBIDDEN);

        // Không đủ quyền thì chuyển về Dashboard
        if (!$hasAllowedRole) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
