<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'quyen' => \App\Http\Middleware\KiemTraQuyen::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('dangnhap'));
        // Đăng xuất không cần mã CSRF: tránh lỗi 419 khi bấm đăng xuất ở tab đã mở lâu / tab khác đã đăng nhập lại
        $middleware->validateCsrfTokens(except: ['dang-xuat']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Mã bảo mật của form hết hạn (để trang quá lâu, hoặc đăng nhập ở tab khác): quay lại kèm thông báo thay vì trang lỗi 419
        // (Laravel đổi TokenMismatchException thành HttpException 419 trước khi gọi đoạn này)
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 419);
            }
            $ve = auth()->check() ? url()->previous() : route('dangnhap');

            return redirect()->to($ve)
                ->withInput($request->except(['password', 'password_confirmation', 'matkhau_cu', '_token']))
                ->with('error', 'Phiên làm việc đã hết hạn (trang để quá lâu hoặc bạn vừa đăng nhập ở tab khác). Vui lòng thao tác lại.');
        });
    })->create();
