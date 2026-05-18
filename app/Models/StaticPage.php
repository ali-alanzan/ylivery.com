<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class StaticPage extends Model
{
    use HasTranslations;

    public const SLUG_PRIVACY_POLICY = 'privacy-policy';

    public const SLUG_ABOUT = 'about';

    /** @var list<string> */
    public const SLUGS = [
        self::SLUG_PRIVACY_POLICY,
        self::SLUG_ABOUT,
    ];

    /** @var list<string> */
    public array $translatable = ['title', 'content'];

    protected $fillable = [
        'slug',
        'title',
        'content',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function findBySlugOrFail(string $slug): self
    {
        if (! in_array($slug, self::SLUGS, true)) {
            abort(404);
        }

        return self::query()->where('slug', $slug)->firstOrFail();
    }
}
