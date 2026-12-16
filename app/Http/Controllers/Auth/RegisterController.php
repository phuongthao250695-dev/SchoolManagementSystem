<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RegisterController extends Controller
{
    protected $authService;
    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Hiển thị form đăng ký.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Xử lý đăng ký. Khi chạy tới đây, dữ liệu ĐÃ được RegisterRequest validate;
     * nếu sai, Laravel tự redirect về form kèm lỗi (HTTP 302, hoặc 422 nếu request JSON).
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $this->authService->register($request->validated());

        // Tạo session ID mới sau khi đăng nhập để chống Session Fixation.
        // $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Registration successful. Welcome!');
    }
}
