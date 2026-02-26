<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use Illuminate\Http\Request;
use Kreait\Firebase\Exception\FirebaseException;
use Google\Cloud\Core\Exception\ServiceException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'firebase.auth' => \App\Http\Middleware\FirebaseAuth::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'mobile.key' => \App\Http\Middleware\CheckMobileAppKey::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Catch gRPC missing extension error specifically
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (str_contains($e->getMessage(), 'requires the gRPC extension')) {
                 return response()->json([
                    'status' => 'error',
                    'message' => 'Server Configuration Error: The gRPC extension is missing. Please install it to use Firestore.',
                    'data' => ['debug_help' => 'Run "pecl install grpc" or enable extension=grpc.so in php.ini']
                ], 500);
            }
            
            // Generic API Error Handler
            if ($request->is('api/*')) {
                // If it's a ValidationException, let Laravel handle it (it returns 422 JSON automatically)
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return null;
                }
                
                // If it's an Auth exception, let Laravel handle it
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Unauthenticated',
                        'code' => 401
                    ], 401);
                }

                $statusCode = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500;
                
                // Customize specific status codes if needed
                if ($statusCode == 404) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Resource Not Found',
                        'code' => 404
                    ], 404);
                }

                return response()->json([
                    'status' => 'error',
                    'message' => 'Internal Server Error',
                    'data' => config('app.debug') ? ['error' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()] : []
                ], $statusCode);
            }
        });

        $exceptions->render(function (FirebaseException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Firebase Service Error',
                    'data' => ['error' => $e->getMessage()]
                ], 503);
            }
        });

        $exceptions->render(function (ServiceException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Database Connection Error (Firestore)',
                    'data' => ['error' => $e->getMessage()]
                ], 503);
            }
        });
    })->create();
