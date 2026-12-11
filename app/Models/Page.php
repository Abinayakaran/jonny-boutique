<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasSlugHistory;
use App\Support\Html;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    use Auditable, HasSlugHistory;

    protected $fillable = ['title', 'slug', 'body', 'is_published', 'show_in_footer', 'meta_title', 'meta_description', 'noindex'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'show_in_footer' => 'boolean', 'noindex' => 'boolean'];
    }

    /** Rich text is sanitised on write, so it is always safe to render unescaped. */
    protected function body(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => Html::clean($value));
    }

    public static function slugType(): string
    {
        return 'page';
    }


    public function url(): string
    {
        return route('page.show', $this->slug);
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body))), 160);
    }
}
