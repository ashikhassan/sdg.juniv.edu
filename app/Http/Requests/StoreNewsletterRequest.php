<?php

namespace App\Http\Requests;

use App\Models\Activity;
use App\Models\Newsletter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNewsletterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * Normalise the "YYYY-MM" month input to the first day of the month.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('month')) && preg_match('/^\d{4}-\d{2}$/', $this->input('month'))) {
            $this->merge(['month' => $this->input('month').'-01']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'month' => ['required', 'date_format:Y-m-d', Rule::unique('newsletters', 'month')->ignore($this->route('newsletter'))],
            'intro' => ['nullable', 'string', 'max:2000'],
            'featured' => ['required', 'array', 'min:1', 'max:'.Newsletter::MAX_FEATURED],
            'featured.*' => [
                'string',
                'distinct',
                Rule::exists('activities', 'id')->where('status', Activity::STATUS_PUBLISH),
            ],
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
            'month.unique' => 'A newsletter for this month already exists.',
            'featured.required' => 'Select at least one published activity to feature.',
            'featured.max' => 'You can feature at most '.Newsletter::MAX_FEATURED.' activities.',
            'featured.*.exists' => 'Only published activities can be featured.',
        ];
    }
}
