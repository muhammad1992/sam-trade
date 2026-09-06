<?php

namespace Modules\Trade\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Modul almashtirish qoidalari buzilganda 422 javob va muammoli barcode'lar qaytariladi.
 */
class ModuleReplacementConflictException extends Exception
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
