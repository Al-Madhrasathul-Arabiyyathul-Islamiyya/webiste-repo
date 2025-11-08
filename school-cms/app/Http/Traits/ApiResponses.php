<?php

namespace App\Http\Traits;

use App\Http\Responses\ApiResponse;
use App\Http\Responses\ApiResourceResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\JsonResponse;

trait ApiResponses
{
    protected function successResponse(
        mixed $data = null,
        ?string $message = null,
        ?array $meta = null,
        int $statusCode = 200
    ): ApiResponse {
        return new ApiResponse('success', $data, $message, $meta, null, $statusCode);
    }

    protected function createdResponse(
        mixed $data = null,
        ?string $message = null,
        ?array $meta = null
    ): ApiResponse {
        return new ApiResponse('success', $data, $message, $meta, null, 201);
    }

    protected function errorResponse(
        string $message,
        ?array $errors = null,
        int $statusCode = 400,
        ?string $errorCode = null
    ): ApiResponse {
        return ApiResponse::error($message, $errorCode, $errors, $statusCode);
    }

    protected function validationErrorResponse(
        Validator $validator,
        string $message = 'Validation failed'
    ): ApiResponse {
        return ApiResponse::validationError($validator->errors()->toArray(), $message);
    }

    protected function notFoundResponse(string $message = 'Resource not found'): ApiResponse
    {
        return ApiResponse::notFound($message);
    }

    protected function unauthorizedResponse(string $message = 'Unauthorized'): ApiResponse
    {
        return ApiResponse::unauthorized($message);
    }

    protected function forbiddenResponse(string $message = 'Forbidden'): ApiResponse
    {
        return ApiResponse::forbidden($message);
    }

    protected function noContentResponse(): ApiResponse
    {
        return new ApiResponse('success', null, null, null, null, 204);
    }

    protected function paginatedResponse(
        LengthAwarePaginator|Paginator $paginator,
        ?string $message = null
    ): ApiResponse {
        $transformedData = $this->transformCollection(collect($paginator->items()));
        return ApiResponse::paginated($paginator, $message, $transformedData);
    }

    protected function resourceResponse(
        Model $resource,
        string $message,
        int $statusCode = 200,
        ?array $additionalData = null
    ): ApiResourceResponse {
        return ApiResourceResponse::make($resource, $message, $statusCode, $additionalData);
    }

    protected function resourceCreatedResponse(
        Model $resource,
        string $message = 'Resource created successfully',
        ?array $additionalData = null
    ): ApiResourceResponse {
        return ApiResourceResponse::created($resource, $message, $additionalData);
    }

    

    /**
     * Transform collection of models using ApiResourceResponse logic
     */
    protected function transformCollection($collection): array
    {
        return $collection->map(function ($item) {
            $response = new ApiResourceResponse($item, '');
            $reflection = new \ReflectionClass($response);
            $method = $reflection->getMethod('transformResource');
            $method->setAccessible(true);
            return $method->invoke($response, $item);
        })->toArray();
    }
}