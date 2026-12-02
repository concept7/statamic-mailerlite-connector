<?php

namespace Concept7\StatamicMailerLiteConnector\FormConnectors;

use Closure;
use Concept7\StatamicMailerLiteConnector\Jobs\SubscribeToMailerLite;
use Concept7\StatamicMailerLiteConnector\MailerLiteAccount;
use Statamic\Contracts\Forms\Submission;
use Statamic\Facades\Blueprint as BlueprintFacade;
use Statamic\Fields\Blueprint;
use Statamic\Fields\Fields;
use Statamic\Fieldtypes\RowId;
use Statamic\Forms\Connectors\Connector;
use Statamic\Statamic;
use Statamic\Support\VueComponent;

class MailerLiteConnector extends Connector
{
    protected static $handle = 'mailerlite';

    protected static $title = 'MailerLite';

    protected $developer = 'Concept7';

    protected $icon = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="4.5" width="19" height="15" rx="2"/><path d="m3 6 9 7 9-7"/></svg>';

    public function description(): ?string
    {
        return __('Subscribe submissions to MailerLite.');
    }

    public function isConfigured(): bool
    {
        return MailerLiteAccount::isConfigured();
    }

    protected function job(Submission $submission, array $connection): ?object
    {
        if (! MailerLiteAccount::isConfigured()) {
            return null;
        }

        return new SubscribeToMailerLite(
            $submission,
            $connection,
            Statamic::isCpRoute() ? null : request()->ip(),
        );
    }

    public function render(): VueComponent
    {
        return VueComponent::render('mailerlite-connector', [
            ...$this->blueprintProps(),
            'groupNames' => MailerLiteAccount::groups(),
            'notConfigured' => ! MailerLiteAccount::isConfigured(),
            'settingsUrl' => MailerLiteAccount::settingsUrl(),
            'labels' => [
                'heading' => __('MailerLite'),
                'add' => __('Add MailerLite Connection'),
                'description' => __('Each submission is sent to MailerLite as a subscriber. Existing subscribers are updated.'),
                'deleteHeading' => __('Delete MailerLite Connection'),
                'deleteDescription' => __('Are you sure you want to delete this MailerLite connection?'),
                'always' => __('Always subscribe'),
                'if' => __('Subscribe if...'),
                'noGroups' => __('No groups'),
                'notConfigured' => __('Add your MailerLite API key in the addon settings before connecting this form.'),
                'openSettings' => __('Open addon settings'),
            ],
        ]);
    }

    public function blueprint(): Blueprint
    {
        return BlueprintFacade::make()->setContents([
            'tabs' => [
                'main' => [
                    'sections' => [
                        [
                            'fields' => [
                                [
                                    'handle' => 'fields',
                                    'field' => [
                                        'type' => 'grid',
                                        'display' => __('Fields'),
                                        'instructions' => __('Choose the MailerLite field each value is sent to. Type @ to insert a form field. A value for Email is required.'),
                                        'mode' => 'table',
                                        'add_row' => __('Add Field'),
                                        'fullscreen' => false,
                                        'default' => [
                                            ['key' => 'email'],
                                        ],
                                        'fields' => [
                                            [
                                                'handle' => 'key',
                                                'field' => [
                                                    'type' => 'select',
                                                    'display' => __('MailerLite Field'),
                                                    'options' => MailerLiteAccount::fields(),
                                                    'searchable' => true,
                                                ],
                                            ],
                                            [
                                                'handle' => 'value',
                                                'field' => [
                                                    'type' => 'autocomplete_editor',
                                                    'display' => __('Value'),
                                                    'options' => $this->form ? $this->mentionOptions() : [],
                                                    'markdown' => false,
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                                [
                                    'handle' => 'groups',
                                    'field' => [
                                        'type' => 'select',
                                        'display' => __('Groups'),
                                        'instructions' => __('Subscribers are added to these groups.'),
                                        'multiple' => true,
                                        'clearable' => true,
                                        'searchable' => true,
                                        'options' => MailerLiteAccount::groups(),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    protected function connectionRules(): array
    {
        return [
            'fields' => [
                'required',
                'array',
                function (string $attribute, mixed $rows, Closure $fail): void {
                    $keys = collect($rows)
                        ->pluck('key')
                        ->filter();

                    if (! $keys->contains('email')) {
                        $fail(__('Map a value to the MailerLite Email field.'));
                    }

                    if ($keys->duplicates()->isNotEmpty()) {
                        $fail(__('Each MailerLite field can only be mapped once.'));
                    }
                },
            ],
            'fields.*.key' => [
                'required',
                'string',
            ],
            'fields.*.value' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * Grid rows written by hand have no row id. Without a stable one, the values and the meta of a row each get a
     * different random id, and the row renders empty in the Control Panel.
     */
    protected function connectionFields(array $connection): Fields
    {
        if (is_array($connection['fields'] ?? null)) {
            $connection['fields'] = collect($connection['fields'])
                ->map(fn (array $row, int $index): array => [
                    app(RowId::class)->handle() => "row-{$index}",
                    ...$row,
                ])
                ->all();
        }

        return parent::connectionFields($connection);
    }
}
