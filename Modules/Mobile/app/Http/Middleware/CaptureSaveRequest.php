<?php

namespace Modules\Mobile\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Mobile\Models\MobileSaveRequestAttempt;
use Symfony\Component\HttpFoundation\Response;

class CaptureSaveRequest
{
    public function handle(Request $request, Closure $next, string $operation): Response
    {
        $rawBody = $request->getContent();
        $requestKey = $request->input('request_key');
        // PostgreSQL text cannot represent NUL or invalid UTF-8 bytes.
        $useBase64 = str_contains($rawBody, "\0") || ! mb_check_encoding($rawBody, 'UTF-8');

        // Commit the incoming body before validation and downstream save transactions.
        $attempt = MobileSaveRequestAttempt::query()->create([
            'operation' => $operation,
            'request_key' => is_string($requestKey) && Str::isUuid($requestKey) ? $requestKey : null,
            'created_by' => $request->user()->getAuthIdentifier(),
            'raw_body' => $useBase64 ? base64_encode($rawBody) : $rawBody,
            'raw_body_encoding' => $useBase64 ? 'base64' : 'utf-8',
            'content_type' => $request->header('Content-Type'),
        ]);

        // Laravel's routing pipeline renders exceptions before returning here.
        $response = $next($request);
        $exception = $response->exception ?? null;

        try {
            $attempt->update([
                'response_status' => $response->getStatusCode(),
                'response_body' => $response->getContent(),
                'exception_class' => $exception !== null ? $exception::class : null,
                'exception_message' => $exception?->getMessage(),
                'completed_at' => now(),
            ]);
        } catch (QueryException $journalException) {
            // The raw body is already durable; do not turn a committed save into a failed response.
            report($journalException);
        }

        return $response;
    }
}
