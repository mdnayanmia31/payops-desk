<?php

namespace App\Http\Requests;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiReviewIndexRequest extends FormRequest
{
    protected $redirectRoute = 'ai-reviews.index';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ai_review_status' => ['nullable', Rule::enum(AiReviewStatus::class)],
            'ai_failure_reason' => ['nullable', Rule::enum(AiFailureReason::class)->except(AiFailureReason::None)],
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }
}
