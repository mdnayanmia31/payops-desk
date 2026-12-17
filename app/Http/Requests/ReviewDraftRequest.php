<?php

namespace App\Http\Requests;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewDraftRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ai_review_status' => ['required', Rule::enum(AiReviewStatus::class)->except(AiReviewStatus::Pending)],
            'edited_body' => ['exclude_unless:ai_review_status,edited', 'required', 'string', 'max:10000'],
            'ai_failure_reason' => [
                'exclude_if:ai_review_status,approved',
                'required_if:ai_review_status,rejected',
                'nullable', Rule::enum(AiFailureReason::class)->except(AiFailureReason::None),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['ai_failure_reason.required_if' => 'Select a failure reason before rejecting this draft.'];
    }
}
