<?php

namespace App\Support\Api;

use Illuminate\Http\JsonResponse;

/** Galat API yang dirender sebagai JSON: {success:false, message, code, errors?} */
class ApiException extends \RuntimeException
{
    public function __construct(string $message, private int $status = 422, private string $errorCode = 'ERROR', private array $errors = [])
    {
        parent::__construct($message);
    }

    public function report(): bool
    {
        return false;
    }

    public function render(): JsonResponse
    {
        return response()->json(array_filter([
            'success' => false,
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
            'errors' => $this->errors ?: null,
        ], fn ($v) => $v !== null), $this->status);
    }
}
