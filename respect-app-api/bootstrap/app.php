<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\ForceJson;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind a load balancer / reverse proxy: trust it for the client IP and scheme.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        $middleware->prepend(AssignRequestId::class);
        $middleware->api(prepend: [ForceJson::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => true);

        $envelope = function (Request $request, int $status, string $code, string $message, ?array $errors = null, array $headers = []): JsonResponse {
            $body = ['message' => $message, 'code' => $code];
            if ($errors !== null) {
                $body['errors'] = $errors;
            }
            $body['request_id'] = $request->attributes->get('request_id');

            return response()->json($body, $status, $headers);
        };

        $exceptions->render(function (ApiException $e, Request $request) use ($envelope) {
            return $envelope($request, $e->status, $e->errorCode, $e->getMessage(), $e->errors);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($envelope) {
            return $envelope($request, 422, 'validation_failed', 'The given data was invalid.', $e->errors());
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($envelope) {
            return $envelope($request, 401, 'unauthenticated', 'Unauthenticated.');
        });

        $exceptions->render(function (AuthorizationException $e, Request $request) use ($envelope) {
            return $envelope($request, 403, 'forbidden', 'This action is not allowed.');
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($envelope) {
            return $envelope($request, 404, 'not_found', 'Not found.');
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($envelope) {
            return $envelope($request, 429, 'rate_limited', 'Too many requests.', null, $e->getHeaders());
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($envelope) {
            $status = $e->getStatusCode();
            $code = match (true) {
                $status === 413 => 'validation_failed',
                $status === 405 => 'method_not_allowed',
                $status >= 500 => 'server_error',
                default => 'http_error',
            };
            $message = $status >= 500 ? 'Server error.' : ($e->getMessage() ?: 'Request failed.');

            return $envelope($request, $status, $code, $message, null, $e->getHeaders());
        });

        // Anything unexpected: log with full detail, answer without leaking internals.
        $exceptions->render(function (Throwable $e, Request $request) use ($envelope) {
            report($e);
            $message = config('app.debug') ? $e->getMessage() : 'Server error.';

            return $envelope($request, 500, 'server_error', $message);
        });
    })->create();
