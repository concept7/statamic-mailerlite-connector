<?php

use Concept7\StatamicMailerLiteConnector\FormConnectors\MailerLiteConnector;
use Concept7\StatamicMailerLiteConnector\Jobs\SubscribeToMailerLite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Validator;
use Statamic\Facades\FormConnector;

it('registers the connector under the mailerlite handle', function () {
    expect(FormConnector::find('mailerlite'))->toBeInstanceOf(MailerLiteConnector::class)
        ->and(MailerLiteConnector::title())->toBe('MailerLite');
});

it('is only configured once an API key is set', function () {
    expect((new MailerLiteConnector)->isConfigured())->toBeFalse();

    useApiKey('  ml-key  ');

    expect((new MailerLiteConnector)->isConfigured())->toBeTrue();
});

it('creates no jobs without an API key', function () {
    $submission = newsletterForm([mailerLiteConnection()])
        ->makeSubmission()
        ->data(['email' => 'jane@example.com']);

    expect($submission->connectionJobs())->toBe([]);
});

it('creates a job per connection with the visitor IP', function () {
    useApiKey('ml-key');
    app()->instance('request', Request::create('/newsletter', 'POST', server: ['REMOTE_ADDR' => '203.0.113.7']));

    $submission = newsletterForm([mailerLiteConnection()])
        ->makeSubmission()
        ->data(['email' => 'jane@example.com']);

    $jobs = $submission->connectionJobs();

    expect($jobs)->toHaveCount(1)
        ->and($jobs[0])->toBeInstanceOf(SubscribeToMailerLite::class)
        ->and($jobs[0]->ipAddress)->toBe('203.0.113.7')
        ->and($jobs[0]->formConnection['id'])->toBe('conn1234');
});

it('does not send the IP of a Control Panel user', function () {
    useApiKey('ml-key');
    app()->instance('request', Request::create('/cp/forms/newsletter/submissions', 'POST', server: ['REMOTE_ADDR' => '198.51.100.1']));

    $submission = newsletterForm([mailerLiteConnection()])
        ->makeSubmission()
        ->data(['email' => 'jane@example.com']);

    expect($submission->connectionJobs()[0]->ipAddress)->toBeNull();
});

it('skips disabled connections and connections whose conditions fail', function () {
    useApiKey('ml-key');

    $form = newsletterForm([
        mailerLiteConnection(['id' => 'disabled', 'enabled' => false]),
        mailerLiteConnection([
            'id' => 'consent',
            'conditions' => [
                ['field' => 'consent', 'operator' => 'equals', 'value' => 'true'],
            ],
        ]),
    ]);

    $withoutConsent = $form->makeSubmission()->data(['email' => 'jane@example.com', 'consent' => false]);
    $withConsent = $form->makeSubmission()->data(['email' => 'jane@example.com', 'consent' => true]);

    expect($withoutConsent->connectionJobs())->toBe([])
        ->and(collect($withConsent->connectionJobs())->map->formConnection->pluck('id')->all())->toBe(['consent']);
});

it('queues the job when the form is submitted', function () {
    useApiKey('ml-key');
    Queue::fake();
    newsletterForm([mailerLiteConnection()]);

    $this->post('/!/forms/newsletter', [
        'name' => 'Jane',
        'email' => 'jane@example.com',
    ]);

    Queue::assertPushed(
        SubscribeToMailerLite::class,
        fn (SubscribeToMailerLite $job): bool => $job->submission->get('email') === 'jane@example.com'
            && $job->ipAddress === '127.0.0.1',
    );
});

it('validates the field mapping', function (array $fields, ?string $error) {
    $connector = (new MailerLiteConnector)->setForm(newsletterForm());

    $validator = Validator::make([['fields' => $fields]], $connector->rules());

    expect($validator->errors()->first())->toBe($error ?? '');
})->with([
    'valid' => [
        [['key' => 'email', 'value' => '[[email]]'], ['key' => 'name', 'value' => '[[name]]']],
        null,
    ],
    'no email row' => [
        [['key' => 'name', 'value' => '[[name]]']],
        'Map a value to the MailerLite Email field.',
    ],
    'duplicate field' => [
        [['key' => 'email', 'value' => '[[email]]'], ['key' => 'email', 'value' => '[[organization]]']],
        'Each MailerLite field can only be mapped once.',
    ],
    'empty value' => [
        [['key' => 'email', 'value' => '']],
        'The 0.fields.0.value field is required.',
    ],
]);

it('gives rows without an id the same id in their values and their meta', function () {
    $connection = mailerLiteConnection([
        'fields' => [
            ['key' => 'email', 'value' => '[[email]]'],
            ['key' => 'name', 'value' => '[[name]]'],
        ],
    ]);
    $connector = (new MailerLiteConnector)->forForm(newsletterForm([$connection]));

    $rowIds = collect($connector->preProcess([$connection])[0]['fields'])->pluck('_id')->all();
    $metaRowIds = array_keys((fn (): array => $this->blueprintProps())->call($connector)['meta']['conn1234']['fields']['existing']);

    expect($rowIds)->toBe(['row-0', 'row-1'])
        ->and($metaRowIds)->toBe($rowIds);
});

it('offers the form fields as mentions', function () {
    $connector = (new MailerLiteConnector)->setForm(newsletterForm());

    $valueField = collect($connector->blueprint()->field('fields')->config()['fields'])->firstWhere('handle', 'value');

    expect($valueField['field']['options'])->toHaveKeys(['name', 'organization', 'email']);
});
