<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckAdminOrStaff
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')
                ->with('error', 'Vui lòng đăng nhập để tiếp tục!');
        }

        $user = Auth::user();

        if ($user->isLocked()) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Tài khoản của bạn đã bị khóa bởi Quản trị viên!');
        }

        if (!$user->isStaffOrAdmin()) {
            Auth::logout();
            $request->session()->regenerate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('error', 'Tài khoản của bạn không có quyền truy cập trang Quản trị!');
        }

        return $next($request);
    }
}