<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    protected $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Hiển thị form đăng nhập.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Xử lý đăng nhập.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $this->authService->login(
            $request->credentials(), // lấy thông tin xác thực (email và passowrd)
            $request->boolean('remember'),
            $request->ip(),
        );

        // có nhiệm vụ tạo Session ID mới và hủy Session ID cũ (đã được tạo trước đó ở Auth::attempt()) nhằm tăng cường bảo mật,
        // $request->session()->regenerate();

        // intended(): quay lại trang user định vào trước khi bị bắt đăng nhập.
        return redirect()->intended(route('dashboard'));
    }

    /**
     * Đăng xuất.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Xóa toàn bộ dữ liệu session cũ và tạo session ID mới.
        $request->session()->invalidate();

        // Tạo CSRF token mới, token cũ không dùng lại được.
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'You have been logged out.');
    }
}
