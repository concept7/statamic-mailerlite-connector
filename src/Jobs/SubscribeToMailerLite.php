<?php

namespace Concept7\StatamicMailerLiteConnector\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use MailerLite\Exceptions\MailerLiteHttpException;
use MailerLite\Exceptions\MailerLiteValidationException;
use MailerLite\MailerLite;
use Statamic\Contracts\Forms\Submission;
use Statamic\Forms\SubmissionMentions;
use Throwable;

class SubscribeToMailerLite implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @param  array{id?: string, fields?: list<array{key?: string, value?: string}>, groups?: list<string>|string}  $formConnection
     */
    public function __construct(
        public Submission $submission,
        public array $formConnection,
        public ?string $ipAddress = null,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [
            10,
            60,
            300,
        ];
    }

    public function handle(MailerLite $mailerLite): void
    {
        $submission = $this->submission->form()->submission($this->submission->id()) ?? $this->submission;

        $values = collect(data_get($this->formConnection, 'fields', []))
            ->filter(fn (mixed $row): bool => is_array($row) && filled($row['key'] ?? null))
            ->mapWithKeys(fn (array $row): array => [
                (string) $row['key'] => trim(SubmissionMentions::replace($submission, (string) ($row['value'] ?? ''))),
            ])
            ->filter(fn (string $value): bool => filled($value));

        $email = $values->pull('email');

        if (blank($email)) {
            Log::warning('MailerLite: submission skipped because it has no email address.', $this->logContext());

            return;
        }

        try {
            $mailerLite->subscribers->create(array_filter([
                'email' => $email,
                'fields' => $values->all(),
                'groups' => array_map(
                    fn (mixed $group): string => (string) $group,
                    array_values(Arr::wrap(data_get($this->formConnection, 'groups', []))),
                ),
                'ip_address' => $this->ipAddress,
            ]));
        } catch (MailerLiteValidationException $exception) {
            Log::warning('MailerLite: subscriber rejected.', [
                ...$this->logContext(),
                'rejected_fields' => array_keys($exception->getErrors()),
            ]);

            $this->fail($exception);
        } catch (MailerLiteHttpException $exception) {
            if ($exception->getCode() === 429) {
                $this->release((int) ($exception->getResponse()->getHeaderLine('Retry-After') ?: 60));

                return;
            }

            if ($exception->getCode() >= 500) {
                throw $exception;
            }

            $this->fail($exception);
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('MailerLite: subscribing failed.', [
            ...$this->logContext(),
            'status' => $exception->getCode(),
            'exception' => $exception::class,
        ]);
    }

    /**
     * @return array{form: string, submission: string, connection: string|null}
     */
    private function logContext(): array
    {
        return [
            'form' => (string) $this->submission->form()->handle(),
            'submission' => (string) $this->submission->id(),
            'connection' => data_get($this->formConnection, 'id'),
        ];
    }
}
