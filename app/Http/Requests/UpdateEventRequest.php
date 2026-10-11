<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event_types' => ['required', 'array', 'min:1'],
            'event_types.*' => ['string', Rule::in(array_keys(Event::EVENT_TYPES))],
            'evidence_url' => ['nullable', 'url', 'max:2048'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf', 'max:15360'],
            'clear_evidence_file' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_types.required' => 'Please select at least one event type.',
            'event_types.min' => 'Please select at least one event type.',
            'evidence_file.mimes' => 'The evidence attachment must be an image (JPEG, PNG, WEBP, GIF) or a PDF file.',
            'evidence_file.max' => 'The evidence file cannot exceed 15MB.',
        ];
    }
}
