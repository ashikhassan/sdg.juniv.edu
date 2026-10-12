<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * Pre-defined recommended tags for sustainability activities.
     *
     * @var list<string>
     */
    public const PREDEFINED_TAGS = [
        'Biodiversity',
        'Campus life',
        'Community',
        'Education',
        'Partnerships',
        'Research',
    ];

    /**
     * Associated activities / programs.
     */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(Activity::class);
    }

    /**
     * Ensure default predefined tags exist in the database.
     */
    public static function ensurePredefined(): void
    {
        foreach (self::PREDEFINED_TAGS as $name) {
            static::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name)]
            );
        }
    }
}
