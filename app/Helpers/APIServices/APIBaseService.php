<?php

namespace App\Helpers\APIServices;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\JsonResponse;

abstract class APIBaseService
{
    protected function respondSuccess($data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return response()->json([
            'status'  => 'success',
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    protected function respondError(string $message = 'Error', int $status = 400, $errors = null): JsonResponse
    {
        $payload = [
            'status'  => 'error',
            'message' => $message,
        ];
        if ($errors) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    protected function respondNotFound(string $message = 'Resource not found'): JsonResponse
    {
        return $this->respondError($message, 404);
    }

    protected function respondValidationError(array $errors): JsonResponse
    {
        return $this->respondError('Validation failed', 422, $errors);
    }

    protected function respondException(\Throwable $e): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Something went wrong',
            'error'   => $e->getMessage(),
        ], 500);
    }

    protected function validate(array $data, array $rules)
    {
        $validator = Validator::make($data, $rules);
        if ($validator->fails()) {
            return $this->respondValidationError($validator->errors()->toArray());
        }

        return $validator->validated();
    }

    //abstract public function list(Request $request): JsonResponse;
    abstract public function create(Request $request): JsonResponse;
    //abstract public function update(Request $request, $id): JsonResponse;
    //abstract public function delete($id): JsonResponse;
}