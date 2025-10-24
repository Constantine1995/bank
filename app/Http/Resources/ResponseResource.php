<?php

namespace App\Http\Resources;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResponseResource extends JsonResource
{
    private bool $success;
    private ?string $message;
    private int $statusCode;

    public function __construct($resource, bool $success = true, ?string $message = null, int $statusCode = 200)
    {
        parent::__construct($resource);
        $this->success = $success;
        $this->message = $message;
        $this->statusCode = $statusCode;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $response = [
            'success' => $this->success,
            'data' => $this->resource,
        ];

        if ($this->message) {
            $response['message'] = $this->message;
        }

        return $response;
    }

    public function withResponse(Request $request, JsonResponse $response)
    {
        $response->setStatusCode($this->statusCode);
    }
}
