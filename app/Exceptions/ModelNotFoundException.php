<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ModelNotFoundException extends Exception
{
    protected string $modelName;

    public function __construct(string $modelName, int $code = 0, ?\Throwable $previous = null)
    {
        $this->modelName = $modelName;
        parent::__construct("{$modelName} non trouvé.", $code, $previous);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => "{$this->modelName} non trouvé.",
        ], 404);
    }
}
