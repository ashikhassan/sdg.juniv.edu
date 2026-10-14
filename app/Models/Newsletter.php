<?php

namespace App\Models;

use Database\Factories\NewsletterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'title',
    'month',
    'intro',
    'created_by',
])]
class Newsletter extends Model
{
    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    /**
     * Maximum number of featured activities per issue.
     */
    public const MAX_FEATURED = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
        ];
    }

    /**
     * Always store the issue month as its first day in plain Y-m-d form.
     */
    protected function month(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): string => Carbon::parse($value)->startOfMonth()->toDateString(),
        );
    }

    /**
     * Activities highlighted in the issue, ordered by their position.
     */
    public function featuredActivities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class, 'newsletter_featured_activities')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /**
     * Admin who created the issue.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Published activities of the issue month that are not featured, listed as links.
     *
     * @return Collection<int, Activity>
     */
    public function otherActivities(): Collection
    {
        return Activity::query()
            ->where('status', Activity::STATUS_PUBLISH)
            ->whereBetween(DB::raw('COALESCE(reviewed_at, created_at)'), [
                $this->month->copy()->startOfMonth(),
                $this->month->copy()->endOfMonth(),
            ])
            ->whereNotIn('id', $this->featuredActivities()->pluck('activities.id'))
            ->orderByDesc(DB::raw('COALESCE(reviewed_at, created_at)'))
            ->get();
    }

    /**
     * Replace featured activities, keeping the given order as position.
     *
     * @param  list<string>  $activityIds
     */
    public function syncFeatured(array $activityIds): void
    {
        $positions = [];
        foreach (array_values(array_unique($activityIds)) as $index => $activityId) {
            $positions[$activityId] = ['position' => $index + 1];
        }

        $this->featuredActivities()->sync($positions);
    }

    /**
     * File name used for the PDF download.
     */
    public function pdfFileName(): string
    {
        return 'ju-sdg-newsletter-'.$this->month->format('Y-m').'.pdf';
    }
}
