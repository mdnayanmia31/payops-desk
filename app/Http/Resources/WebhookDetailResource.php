<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class WebhookDetailResource extends WebhookResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'endpoint_url' => $this->endpoint_url,
            'request_headers' => $this->request_headers,
            'request_payload' => $this->request_payload,
            'response_body' => $this->response_body,
            'tickets' => $this->whenLoaded('tickets'),
        ];
    }
}
