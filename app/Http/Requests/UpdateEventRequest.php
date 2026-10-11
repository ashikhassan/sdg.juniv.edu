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
            'sdg_goals' => ['nullable', 'array'],
            'sdg_goals.*' => ['integer', 'min:1', 'max:17'],
            'evidence_url' => ['nullable', 'url', 'max:2048'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx', 'max:15360'],
            'clear_evidence_file' => ['nullable', 'boolean'],
            'attachment_files' => ['nullable', 'array'],
            'attachment_files.*' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx', 'max:15360'],
            'attachment_urls' => ['nullable', 'array'],
            'attachment_urls.*' => ['nullable', 'url', 'max:2048'],
            'delete_attachment_ids' => ['nullable', 'array'],
            'delete_attachment_ids.*' => ['integer', 'exists:event_attachments,id'],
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
            'evidence_file.mimes' => 'The evidence attachment must be an image, PDF, or Word document.',
            'attachment_files.*.mimes' => 'Each attachment file must be an image, PDF, or Word document.',
            'attachment_files.*.max' => 'Attachment files cannot exceed 15MB each.',
        ];
    }
}
