<?php

namespace App\Enums;

/**
 * Admin roles and the abilities each one grants. Owner can do everything (Gate::before).
 */
enum Role: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Editor = 'editor';
    case Analyst = 'analyst';

    public const ABILITIES = [
        'analytics.view' => 'View analytics & reports',
        'catalog.manage' => 'Manage products, categories, stock & marketplace links',
        'orders.manage' => 'View and fulfil website orders (customer names and addresses)',
        'content.manage' => 'Manage pages & banners',
        'seo.manage' => 'Manage SEO settings',
        'settings.manage' => 'Manage store settings',
        'users.manage' => 'Manage admin users & roles',
        'audit.view' => 'View the activity log',
    ];

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Full access, including users and settings.',
            self::Manager => 'Orders, catalogue, stock, content, SEO, analytics and the activity log.',
            self::Editor => 'Catalogue, stock and content only.',
            self::Analyst => 'Read-only analytics and reports.',
        };
    }

    /** @return array<int,string> */
    public function abilities(): array
    {
        return match ($this) {
            self::Owner => array_keys(self::ABILITIES),
            self::Manager => ['analytics.view', 'orders.manage', 'catalog.manage', 'content.manage', 'seo.manage', 'audit.view'],
            self::Editor => ['catalog.manage', 'content.manage'],
            self::Analyst => ['analytics.view'],
        };
    }

    public function can(string $ability): bool
    {
        return in_array($ability, $this->abilities(), true);
    }

    /** @return array<string,string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->label()])->all();
    }
}
