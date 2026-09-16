<?php

namespace Modules\Mobile\Services;

use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Modules\Mobile\Models\MobileSaveRequest;

class SaveRequestService
{
    /**
     * @param  array<string, mixed>  $data
     * @param  Closure(): array<string, mixed>  $save
     * @return array<string, mixed>
     */
    public function execute(string $operation, array $data, User $actor, Closure $save): array
    {
        $requestKey = $data['request_key'] ?? null;
        if ($requestKey === null) {
            return $save();
        }

        unset($data['request_key']);
        $payloadHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));

        try {
            return (new MobileSaveRequest)->getConnection()->transaction(function () use ($operation, $requestKey, $data, $payloadHash, $actor, $save): array {
                $existing = MobileSaveRequest::query()
                    ->where('operation', $operation)
                    ->where('request_key', $requestKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return $this->replay($existing, $payloadHash, $actor);
                }

                $request = MobileSaveRequest::query()->create([
                    'operation' => $operation,
                    'request_key' => $requestKey,
                    'payload' => $data,
                    'payload_hash' => $payloadHash,
                    'created_by' => $actor->id,
                    'result' => [],
                ]);
                $result = $save();
                $request->update(['result' => $result]);

                return $result;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            $existing = MobileSaveRequest::query()
                ->where('operation', $operation)
                ->where('request_key', $requestKey)
                ->first();

            if ($existing === null) {
                throw $exception;
            }

            return $this->replay($existing, $payloadHash, $actor);
        }
    }

    /** @return array<string, mixed> */
    private function replay(MobileSaveRequest $request, string $payloadHash, User $actor): array
    {
        if ((int) $request->created_by !== (int) $actor->id) {
            throw new AuthorizationException('Ключ запроса принадлежит другому пользователю.');
        }

        if (! hash_equals($request->payload_hash, $payloadHash)) {
            throw ValidationException::withMessages(['request_key' => 'Ключ запроса уже использован с другими данными.']);
        }

        return $request->result;
    }
}
