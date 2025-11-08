<?php

namespace App\Http\Requests\Api;

use App\Http\Traits\ApiResponses;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    use ApiResponses;

    protected function failedValidation(Validator $validator)
    {
        $apiResponse = $this->validationErrorResponse($validator);
        throw new HttpResponseException($apiResponse->toResponse(request()));
    }
}
