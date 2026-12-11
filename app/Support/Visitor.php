<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Privacy-preserving visitor fingerprint for analytics.
 *
 * The hash is salted with the app key and the current date, so it supports
 * "unique visitors per day" without storing an IP address or linking a person across days.
 */
final class Visitor
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora link|'
        .'whatsapp|telegram|discord|preview|headless|lighthouse|pagespeed|gtmetrix|curl|wget|python-requests|'
        .'httpclient|axios|node-fetch|go-http|java\/|okhttp|scrapy|ahrefs|semrush|mj12|dotbot|petalbot|yandex|baidu|duckduck/i';

    public function __construct(private readonly Request $request) {}

    public function hash(): string
    {
        return hash_hmac(
            'sha256',
            implode('|', [now()->toDateString(), $this->request->ip(), (string) $this->request->userAgent()]),
            (string) config('app.key'),
        );
    }

    public function isBot(): bool
    {
        $ua = (string) $this->request->userAgent();

        return $ua === '' || preg_match(self::BOT_PATTERN, $ua) === 1;
    }

    public function device(): string
    {
        $ua = strtolower((string) $this->request->userAgent());

        return match (true) {
            str_contains($ua, 'ipad') || str_contains($ua, 'tablet') || (str_contains($ua, 'android') && ! str_contains($ua, 'mobile')) => 'tablet',
            str_contains($ua, 'mobi') || str_contains($ua, 'iphone') || str_contains($ua, 'android') => 'mobile',
            default => 'desktop',
        };
    }

    /** External referrer host only (never full URLs, which can carry personal data). */
    public function referrerHost(): ?string
    {
        $host = parse_url((string) $this->request->headers->get('referer'), PHP_URL_HOST);

        if (! $host || strcasecmp($host, $this->request->getHost()) === 0) {
            return null;
        }

        return substr(strtolower($host), 0, 120);
    }
}
