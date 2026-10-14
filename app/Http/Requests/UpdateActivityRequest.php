<?php

namespace App\Http\Requests;

use App\Models\Activity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateActivityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'status' => ['nullable', 'string', Rule::in(array_keys(Activity::STATUSES))],
            'moderation_comment' => ['nullable', 'string', 'max:2000'],
            'intro' => ['nullable', 'string', 'max:1000'],
            'description' => ['required', 'string'],
            'activity_types' => ['required', 'array', 'min:1'],
            'activity_types.*' => ['string', Rule::in(array_keys(Activity::ACTIVITY_TYPES))],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'sdg_goals' => ['nullable', 'array'],
            'sdg_goals.*' => ['integer', 'min:1', 'max:17'],
            'evidence_url' => ['nullable', 'url', 'max:2048'],
            'evidence_file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx', 'max:25600'],
            'clear_evidence_file' => ['nullable', 'boolean'],
            'attachment_files' => ['nullable', 'array'],
            'attachment_files.*' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx', 'max:25600'],
            'attachment_urls' => ['nullable', 'array'],
            'attachment_urls.*' => ['nullable', 'url', 'max:2048'],
            'attachments' => ['nullable', 'array'],
            'attachments.*.type' => ['nullable', 'string', 'in:pdf,doc,image,link,report,other'],
            'attachments.*.title' => ['nullable', 'string', 'max:255'],
            'attachments.*.file' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,pdf,doc,docx', 'max:25600'],
            'attachments.*.url' => ['nullable', 'url', 'max:2048'],
            'delete_attachment_ids' => ['nullable', 'array'],
            'delete_attachment_ids.*' => ['integer', 'exists:activity_attachments,id'],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'activity_types.required' => 'Please select at least one activity type.',
            'activity_types.min' => 'Please select at least one activity type.',
            'evidence_file.mimes' => 'The evidence attachment must be an image, PDF, or Word document.',
            'attachment_files.*.mimes' => 'Each attachment file must be an image, PDF, or Word document.',
            'attachment_files.*.max' => 'Attachment files cannot exceed 15MB each.',
        ];
    }
}
