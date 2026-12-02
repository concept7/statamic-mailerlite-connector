<?php

use Concept7\StatamicMailerLiteConnector\MailerLiteAccount;

it('reads the API key from the addon settings', function () {
    expect(MailerLiteAccount::apiKey())->toBeNull();

    useApiKey('  ml-key ');

    expect(MailerLiteAccount::apiKey())->toBe('ml-key');
});

it('returns nothing without an API key, without calling MailerLite', function () {
    $client = fakeMailerLite();

    expect(MailerLiteAccount::groups())->toBe([])
        ->and(MailerLiteAccount::fields())->toBe(['email' => 'Email'])
        ->and($client->requests)->toBe([]);
});

it('loads every page of groups', function () {
    useApiKey('ml-key');
    $client = fakeMailerLite()
        ->push(200, ['data' => [['id' => '1', 'name' => 'Alumni']], 'meta' => ['last_page' => 2]])
        ->push(200, ['data' => [['id' => '2', 'name' => 'Newsletter']], 'meta' => ['last_page' => 2]]);

    expect(MailerLiteAccount::groups())->toBe(['1' => 'Alumni', '2' => 'Newsletter'])
        ->and($client->requests)->toHaveCount(2)
        ->and($client->requests[1]->getUri()->getQuery())->toContain('page=2');
});

it('lists the subscriber fields with email first', function () {
    useApiKey('ml-key');
    fakeMailerLite()->push(200, ['data' => [
        ['key' => 'company', 'name' => 'Company'],
        ['key' => 'name', 'name' => 'Name'],
    ], 'meta' => ['last_page' => 1]]);

    expect(MailerLiteAccount::fields())->toBe([
        'email' => 'Email',
        'company' => 'Company',
        'name' => 'Name',
    ]);
});

it('caches lookups', function () {
    useApiKey('ml-key');
    $client = fakeMailerLite()->push(200, ['data' => [['id' => '1', 'name' => 'Alumni']], 'meta' => ['last_page' => 1]]);

    MailerLiteAccount::groups();
    MailerLiteAccount::groups();

    expect($client->requests)->toHaveCount(1);
});

it('returns nothing when MailerLite fails, and does not cache the failure', function () {
    useApiKey('ml-key');
    $client = fakeMailerLite()
        ->push(401, ['message' => 'Unauthenticated.'])
        ->push(200, ['data' => [['id' => '1', 'name' => 'Alumni']], 'meta' => ['last_page' => 1]]);

    expect(MailerLiteAccount::groups())->toBe([])
        ->and(MailerLiteAccount::groups())->toBe(['1' => 'Alumni'])
        ->and($client->requests)->toHaveCount(2);
});
