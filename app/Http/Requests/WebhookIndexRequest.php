<?php

namespace App\Http\Requests;

use App\Enums\WebhookSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebhookIndexRequest extends FormRequest
{
    protected $redirectRoute = 'webhooks.index';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:150'],
            'source' => ['nullable', Rule::enum(WebhookSource::class)],
            'status' => ['nullable', Rule::in(['failed', '2xx', '4xx', '5xx', 'invalid'])],
            'period' => ['nullable', Rule::in(['24h', '7d'])],
            'event' => ['nullable', 'string', 'max:128'],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }
}
