<?php

namespace App\Enums;

enum Marketplace: string
{
    case Amazon = 'amazon';
    case Flipkart = 'flipkart';
    case Meesho = 'meesho';

    public function label(): string
    {
        return match ($this) {
            self::Amazon => 'Amazon',
            self::Flipkart => 'Flipkart',
            self::Meesho => 'Meesho',
        };
    }

    /** Hostnames a listing URL may point to. Anything else is rejected, so /go/ can never become an open redirect. */
    public function allowedHosts(): array
    {
        return match ($this) {
            self::Amazon => ['amazon.in', 'www.amazon.in', 'amzn.in', 'amzn.to'],
            self::Flipkart => ['flipkart.com', 'www.flipkart.com', 'dl.flipkart.com', 'fkrt.it'],
            self::Meesho => ['meesho.com', 'www.meesho.com'],
        };
    }

    public function idLabel(): string
    {
        return match ($this) {
            self::Amazon => 'ASIN',
            self::Flipkart => 'FSN',
            self::Meesho => 'Catalog ID',
        };
    }

    /** Tailwind utility classes for the marketplace's button (kept here so every view is consistent). */
    public function buttonClasses(): string
    {
        return match ($this) {
            // One quiet house style for every store: the store's name on the button identifies it.
            self::Amazon, self::Flipkart, self::Meesho => 'bg-brand-700 text-white hover:bg-brand-800',
        };
    }

    public function isAllowedUrl(string $url): bool
    {
        $parts = parse_url($url);

        return isset($parts['scheme'], $parts['host'])
            && $parts['scheme'] === 'https'
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && in_array(strtolower($parts['host']), $this->allowedHosts(), true);
    }

    /** @return array<string,string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $m) => [$m->value => $m->label()])->all();
    }
}
