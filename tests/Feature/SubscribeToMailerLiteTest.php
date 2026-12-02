<?php

use Concept7\StatamicMailerLiteConnector\Jobs\SubscribeToMailerLite;
use Illuminate\Support\Facades\Log;
use MailerLite\Exceptions\MailerLiteHttpException;
use MailerLite\MailerLite;
use Statamic\Contracts\Forms\Submission;

function newsletterSubmission(array $data): Submission
{
    return newsletterForm([mailerLiteConnection()])
        ->makeSubmission()
        ->data($data);
}

function subscribeJob(Submission $submission, array $connection = [], ?string $ipAddress = '203.0.113.7'): SubscribeToMailerLite
{
    return (new SubscribeToMailerLite($submission, mailerLiteConnection($connection), $ipAddress))->withFakeQueueInteractions();
}

it('sends the mapped values to MailerLite', function () {
    $client = fakeMailerLite();

    subscribeJob(newsletterSubmission([
        'name' => '  Jane Doe ',
        'organization' => 'Concept7',
        'email' => 'jane@example.com',
    ]))->handle(app(MailerLite::class));

    expect($client->requests)->toHaveCount(1)
        ->and($client->requests[0]->getMethod())->toBe('POST')
        ->and((string) $client->requests[0]->getUri())->toBe('https://connect.mailerlite.com/api/subscribers')
        ->and($client->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer test-key')
        ->and($client->lastJson())->toBe([
            'email' => 'jane@example.com',
            'fields' => [
                'name' => 'Jane Doe',
                'company' => 'Concept7',
            ],
            'ip_address' => '203.0.113.7',
        ]);
});

it('combines mentions and text, leaves out empty values and adds the groups', function () {
    $client = fakeMailerLite();

    subscribeJob(newsletterSubmission(['name' => 'Jane', 'email' => 'jane@example.com']), [
        'fields' => [
            ['key' => 'email', 'value' => '[[email]]'],
            ['key' => 'name', 'value' => '[[name]] ([[form.title]])'],
            ['key' => 'company', 'value' => '[[organization]]'],
        ],
        'groups' => ['111', '222'],
    ], ipAddress: null)->handle(app(MailerLite::class));

    expect($client->lastJson())->toBe([
        'email' => 'jane@example.com',
        'fields' => [
            'name' => 'Jane (Newsletter)',
        ],
        'groups' => ['111', '222'],
    ]);
});

it('skips submissions without an email address', function () {
    $client = fakeMailerLite();
    Log::spy();

    subscribeJob(newsletterSubmission(['name' => 'Jane']))->handle(app(MailerLite::class));

    expect($client->requests)->toBe([]);
    Log::shouldHaveReceived('warning')->once();
});

it('fails without retrying when MailerLite rejects the subscriber, without logging values', function () {
    $client = fakeMailerLite()->push(422, [
        'message' => 'The given data was invalid.',
        'errors' => ['email' => ['The email must be a valid email address.']],
    ]);
    Log::spy();

    $job = subscribeJob(newsletterSubmission(['email' => 'not-an-email']));
    $job->handle(app(MailerLite::class));

    $job->assertFailed();
    Log::shouldHaveReceived('warning')->withArgs(
        fn (string $message, array $context): bool => $context['rejected_fields'] === ['email']
            && ! str_contains(json_encode($context), 'not-an-email'),
    );
});

it('releases the job when MailerLite rate limits', function () {
    fakeMailerLite()->push(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '30']);

    $job = subscribeJob(newsletterSubmission(['email' => 'jane@example.com']));
    $job->handle(app(MailerLite::class));

    $job->assertReleased(30);
});

it('fails without retrying when the API key is refused', function () {
    fakeMailerLite()->push(401, ['message' => 'Unauthenticated.']);

    $job = subscribeJob(newsletterSubmission(['email' => 'jane@example.com']));
    $job->handle(app(MailerLite::class));

    $job->assertFailed();
});

it('throws on server errors so the queue retries', function () {
    fakeMailerLite()->push(503, 'Service Unavailable');

    $job = subscribeJob(newsletterSubmission(['email' => 'jane@example.com']));

    expect(fn () => $job->handle(app(MailerLite::class)))->toThrow(MailerLiteHttpException::class);
    $job->assertNotFailed();
});

it('logs failures without submission values', function () {
    Log::spy();

    subscribeJob(newsletterSubmission(['email' => 'jane@example.com']))->failed(new RuntimeException('boom', 500));

    Log::shouldHaveReceived('error')->withArgs(
        fn (string $message, array $context): bool => $context['form'] === 'newsletter'
            && $context['connection'] === 'conn1234'
            && $context['status'] === 500
            && ! str_contains(json_encode($context), 'jane@example.com'),
    );
});
