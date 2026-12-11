<?php

namespace App\Support\Seo;

use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Everything the <head> needs for one page. Built in the controller, rendered by <x-seo.head>.
 */
final class SeoData
{
    /** @var array<int,array> JSON-LD graphs */
    public array $schema = [];

    public function __construct(
        public string $title,
        public string $description = '',
        public ?string $canonical = null,
        public bool $index = true,
        public bool $follow = true,
        public string $type = 'website',
        public ?string $image = null,
        public ?string $imageAlt = null,
        public ?string $prevUrl = null,
        public ?string $nextUrl = null,
    ) {
        $this->description = Str::limit(trim(preg_replace('/\s+/', ' ', $description)), 160, '…');
    }

    public static function make(string $title, ?string $description = null): self
    {
        return new self($title, $description ?? (string) Setting::get('default_meta_description'));
    }

    public function canonical(?string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function noindex(bool $follow = true): self
    {
        $this->index = false;
        $this->follow = $follow;

        return $this;
    }

    public function image(?string $url, ?string $alt = null): self
    {
        $this->image = $url;
        $this->imageAlt = $alt;

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function schema(array ...$graphs): self
    {
        foreach ($graphs as $graph) {
            if ($graph) {
                $this->schema[] = $graph;
            }
        }

        return $this;
    }

    public function pagination(?string $prev, ?string $next): self
    {
        $this->prevUrl = $prev;
        $this->nextUrl = $next;

        return $this;
    }

    public function fullTitle(): string
    {
        $site = Setting::get('site_name', 'Jonny Boutique');

        return Str::contains($this->title, $site) ? $this->title : "{$this->title} | {$site}";
    }

    public function robots(): string
    {
        return ($this->index ? 'index' : 'noindex').','.($this->follow ? 'follow' : 'nofollow')
            .($this->index ? ',max-image-preview:large,max-snippet:-1' : '');
    }
}
