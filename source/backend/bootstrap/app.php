<?php

use App\Exceptions\BusinessException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*', 'sanctum/*') || $request->expectsJson());
        $exceptions->dontReport([BusinessException::class]);
        $exceptions->report(function (QueryException $exception): void {
            Log::error('Database operation failed.', ['sqlstate' => $exception->getCode()]);
        })->stop();
        $exceptions->respond(function ($response, Throwable $error, Request $request) {
            if (! $request->is('api/*', 'sanctum/*')) {
                return $response;
            }

            if ($error instanceof BusinessException) {
                return response()->json(['message' => $error->getMessage(), 'code' => $error->errorCode], $error->status);
            }

            if ($error instanceof ValidationException) {
                return response()->json([
                    'message' => 'Dữ liệu chưa hợp lệ.',
                    'code' => 'VALIDATION_ERROR',
                    'errors' => $error->errors(),
                ], 422);
            }

            $status = $response->getStatusCode();
            [$code, $message] = match ($status) {
                401 => ['UNAUTHENTICATED', 'Vui lòng đăng nhập.'],
                403 => ['FORBIDDEN', 'Bạn không có quyền thực hiện thao tác này.'],
                404 => ['NOT_FOUND', 'Không tìm thấy dữ liệu.'],
                405 => ['METHOD_NOT_ALLOWED', 'Phương thức không được hỗ trợ.'],
                419 => ['CSRF_MISMATCH', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.'],
                429 => ['RATE_LIMITED', 'Bạn thao tác quá nhanh. Vui lòng thử lại sau.'],
                default => ['SERVER_ERROR', 'Hệ thống chưa xử lý được yêu cầu.'],
            };

            return response()->json(
                ['message' => $message, 'code' => $code],
                $status,
                $error instanceof HttpExceptionInterface ? $error->getHeaders() : [],
            );
        });
    })->create();
