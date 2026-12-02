<?php

use Concept7\StatamicMailerLiteConnector\MailerLiteAccount;
use Concept7\StatamicMailerLiteConnector\Tests\Support\FakeHttpClient;
use Concept7\StatamicMailerLiteConnector\Tests\TestCase;
use MailerLite\Common\HttpLayer;
use MailerLite\MailerLite;
use Statamic\Contracts\Forms\Form;
use Statamic\Facades\Addon;
use Statamic\Facades\Form as FormFacade;

uses(TestCase::class)->in(__DIR__);

function useApiKey(?string $apiKey): void
{
    Addon::get(MailerLiteAccount::PACKAGE)
        ->settings()
        ->set('api_key', $apiKey)
        ->save();
}

function fakeMailerLite(): FakeHttpClient
{
    $client = new FakeHttpClient;

    app()->bind(MailerLite::class, fn (): MailerLite => new MailerLite(
        ['api_key' => 'test-key'],
        new HttpLayer(['api_key' => 'test-key'], $client),
    ));

    return $client;
}

/**
 * @param  list<array<string, mixed>>  $connections
 */
function newsletterForm(array $connections = []): Form
{
    $form = FormFacade::make('newsletter')
        ->title('Newsletter')
        ->formFields([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text', 'display' => 'Name']],
                ['handle' => 'organization', 'field' => ['type' => 'text', 'display' => 'Organization']],
                ['handle' => 'email', 'field' => ['type' => 'text', 'input_type' => 'email', 'display' => 'Email']],
                ['handle' => 'consent', 'field' => ['type' => 'toggle', 'display' => 'Consent']],
            ],
        ])
        ->connections(['mailerlite' => $connections]);

    $form->save();

    return $form;
}

/**
 * @return array<string, mixed>
 */
function mailerLiteConnection(array $overrides = []): array
{
    return [
        'id' => 'conn1234',
        'fields' => [
            ['id' => 'row1', 'key' => 'email', 'value' => '[[email]]'],
            ['id' => 'row2', 'key' => 'name', 'value' => '[[name]]'],
            ['id' => 'row3', 'key' => 'company', 'value' => '[[organization]]'],
        ],
        ...$overrides,
    ];
}
