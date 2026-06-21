<?php

namespace Modules\Mobile\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Sklad qoidasi buzilganda (sotib bo'lmaydigan yoki qayta qabul qilib
 * bo'lmaydigan qurilmalar) tashlanadi. 422 + muammoli barcode'lar ro'yxati.
 */
class StockConflictException extends Exception
{
    /**
     * @param  list<array{barcode: string, reason: string}>  $conflicts
     */
    public function __construct(
        string $message,
        public readonly string $errorCode,
        public readonly array $conflicts,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
            'conflicts' => $this->conflicts,
        ], 422);
    }
}
