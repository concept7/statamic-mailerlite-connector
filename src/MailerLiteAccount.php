<?php

namespace Concept7\StatamicMailerLiteConnector;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use MailerLite\MailerLite;
use Statamic\Facades\Addon;

class MailerLiteAccount
{
    public const string PACKAGE = 'concept7/statamic-mailerlite-connector';

    private const int CACHE_SECONDS = 300;

    private const int PAGE_SIZE = 100;

    private const int MAX_PAGES = 20;

    public static function apiKey(): ?string
    {
        $apiKey = trim((string) Addon::get(self::PACKAGE)->setting('api_key'));

        return filled($apiKey) ? $apiKey : null;
    }

    public static function isConfigured(): bool
    {
        return filled(self::apiKey());
    }

    public static function settingsUrl(): ?string
    {
        return Addon::get(self::PACKAGE)->settingsUrl();
    }

    /**
     * The account's groups, keyed by id.
     *
     * @return array<string, string>
     */
    public static function groups(): array
    {
        return self::remember('groups', fn (MailerLite $mailerLite): array => collect(self::allPages(
            fn (int $page): array => $mailerLite->groups->get([
                'limit' => self::PAGE_SIZE,
                'page' => $page,
                'sort' => 'name',
            ])
        ))
            ->mapWithKeys(fn (array $group): array => [(string) $group['id'] => (string) $group['name']])
            ->all());
    }

    /**
     * The account's subscriber fields, keyed by field key, with the built-in email first.
     *
     * @return array<string, string>
     */
    public static function fields(): array
    {
        $fields = self::remember('fields', fn (MailerLite $mailerLite): array => collect(self::allPages(
            fn (int $page): array => $mailerLite->fields->get([
                'limit' => self::PAGE_SIZE,
                'page' => $page,
                'sort' => 'name',
            ])
        ))
            ->mapWithKeys(fn (array $field): array => [(string) $field['key'] => (string) $field['name']])
            ->all());

        return [
            'email' => __('Email'),
            ...Arr::except($fields, 'email'),
        ];
    }

    /**
     * Cache a lookup per API key. Failures are not cached, so the Control Panel recovers as soon as MailerLite does.
     *
     * @param  Closure(MailerLite): array<string, string>  $lookup
     * @return array<string, string>
     */
    private static function remember(string $name, Closure $lookup): array
    {
        $apiKey = self::apiKey();

        if (blank($apiKey)) {
            return [];
        }

        return rescue(
            fn (): array => Cache::remember(
                'statamic-mailerlite-connector:'.$name.':'.hash('sha256', $apiKey),
                self::CACHE_SECONDS,
                fn (): array => $lookup(app(MailerLite::class)),
            ),
            [],
            report: false,
        );
    }

    /**
     * @param  Closure(int): array<string, mixed>  $fetchPage
     * @return list<array<string, mixed>>
     */
    private static function allPages(Closure $fetchPage): array
    {
        $items = [];
        $page = 1;

        do {
            $response = $fetchPage($page);
            $items = [...$items, ...data_get($response, 'body.data', [])];
            $lastPage = (int) data_get($response, 'body.meta.last_page', 1);
            $page++;
        } while ($page <= $lastPage && $page <= self::MAX_PAGES);

        return $items;
    }
}
