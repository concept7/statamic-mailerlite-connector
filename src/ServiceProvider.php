<?php

namespace Concept7\StatamicMailerLiteConnector;

use Concept7\StatamicMailerLiteConnector\FormConnectors\MailerLiteConnector;
use MailerLite\MailerLite;
use Statamic\Providers\AddonServiceProvider;

class ServiceProvider extends AddonServiceProvider
{
    protected $formConnectors = [
        MailerLiteConnector::class,
    ];

    protected $vite = [
        'input' => [
            'resources/js/cp.js',
        ],
        'publicDirectory' => 'resources/dist',
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(MailerLite::class, fn (): MailerLite => new MailerLite([
            'api_key' => (string) MailerLiteAccount::apiKey(),
        ]));

        $this->loadJsonTranslationsFrom(__DIR__.'/../lang');
    }
}
