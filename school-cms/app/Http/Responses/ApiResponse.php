<?php

namespace App\Http\Responses;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ApiResponse implements Responsable
{
    protected string $status;
    protected mixed $data;
    protected ?string $message;
    protected ?array $meta;
    protected ?array $errors;
    protected int $statusCode;

    public function __construct(
        string $status = 'success',
        mixed $data = null,
        ?string $message = null,
        ?array $meta = null,
        ?array $errors = null,
        int $statusCode = 200
    ) {
        $this->status = $status;
        $this->data = $data;
        $this->message = $message;
        $this->meta = $meta;
        $this->errors = $errors;
        $this->statusCode = $statusCode;
    }

    public function toResponse($request): JsonResponse
    {
        $response = [
            'status' => $this->status,
        ];

        if ($this->status === 'success') {
            if ($this->data !== null) {
                $response['data'] = $this->data;
            }
            if ($this->meta !== null) {
                $response['meta'] = $this->meta;
            }
        } else { // status is 'error'
            $errorContent = [
                'message' => $this->message,
            ];
            if ($this->errors !== null) {
                $errorContent = array_merge($errorContent, $this->errors);
            }
            $response['error'] = $errorContent;
        }

        return response()->json($response, $this->statusCode);
    }

    public static function success(
        mixed $data = null,
        ?array $meta = null,
        int $statusCode = 200
    ): self {
        return new self('success', $data, null, $meta, null, $statusCode);
    }

    public static function created(
        mixed $data = null,
        ?array $meta = null
    ): self {
        return new self('success', $data, null, $meta, null, 201);
    }

    public static function error(
        string $message,
        ?string $errorCode = null,
        ?array $details = null,
        int $statusCode = 400
    ): self {
        $errorData = array_filter([
            'code' => $errorCode,
            'message' => $message,
            'details' => $details,
        ]);

        return new self('error', null, $message, null, $errorData, $statusCode);
    }

    public static function validationError(
        array $errors,
        string $message = 'Validation failed'
    ): self {
        return new self('error', null, $message, null, ['validation' => $errors], 422);
    }

    public static function notFound(string $message = 'Resource not found'): self
    {
        return new self('error', null, $message, null, null, 404);
    }

    public static function unauthorized(string $message = 'Unauthorized'): self
    {
        return new self('error', null, $message, null, null, 401);
    }

    public static function forbidden(string $message = 'Forbidden'): self
    {
        return new self('error', null, $message, null, null, 403);
    }

    public static function paginated(
        LengthAwarePaginator|Paginator $paginator,
        ?string $message = null,
        ?array $transformedData = null
    ): self {
        $data = $transformedData ?? $paginator->items();
        
        if ($paginator instanceof LengthAwarePaginator) {
            $meta = [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'has_more_pages' => $paginator->hasMorePages(),
                ]
            ];
        } else {
            $meta = [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'has_more_pages' => $paginator->hasMorePages(),
                ]
            ];
        }

        return new self('success', $data, $message, $meta);
    }
}
