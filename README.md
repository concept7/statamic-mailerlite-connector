![MailerLite Connector for Statamic: send form submissions to MailerLite](https://raw.githubusercontent.com/concept7/statamic-mailerlite-connector/0.x/art/banner.png)

# MailerLite Connector for Statamic

[![Latest Version on Packagist](https://img.shields.io/packagist/v/concept7/statamic-mailerlite-connector.svg?style=flat-square)](https://packagist.org/packages/concept7/statamic-mailerlite-connector)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/concept7/statamic-mailerlite-connector/run-tests.yml?branch=0.x&label=tests&style=flat-square)](https://github.com/concept7/statamic-mailerlite-connector/actions?query=workflow%3Arun-tests+branch%3A0.x)
[![Total Downloads](https://img.shields.io/packagist/dt/concept7/statamic-mailerlite-connector.svg?style=flat-square)](https://packagist.org/packages/concept7/statamic-mailerlite-connector)

A [Statamic](https://statamic.com) form connector that subscribes form submissions to [MailerLite](https://www.mailerlite.com). Connect a form on its **Connect** tab, map MailerLite fields to values from the submission, and pick the groups subscribers are added to.

## Requirements

- PHP 8.4+
- Statamic 6.44+ (form connectors)
- Laravel 12 or 13
- A queue worker, or the `sync` queue driver

## Installation

```bash
composer require concept7/statamic-mailerlite-connector
```

## Configuration

Add your MailerLite API key in the Control Panel under **Tools → Addons → MailerLite Connector → Settings**. Create a key in MailerLite under **Integrations → MailerLite API**.

The key is stored in `resources/addons/statamic-mailerlite-connector.yaml`. Without a key, MailerLite connections are skipped and the Connect tab asks for one.

## Usage

Open a form in the Control Panel, go to **Connect** and add a **MailerLite** connection:

- **Fields**: each row sends a value to one MailerLite subscriber field. Type `@` in the value to insert a form field, such as `@email`, or combine fields and text: `@first_name @last_name`. A row for **Email** is required; every other row is optional.
- **Groups**: subscribers are added to these groups. Leave empty to only create or update the subscriber.
- **Conditions**: like every connection, a MailerLite connection can be sent always, or only when the submission matches conditions, for example when a consent checkbox is ticked.

A form can have several MailerLite connections, for example one per group with its own conditions.

The connection is stored on the form itself:

```yaml
connections:
  mailerlite:
    - id: aB3dE5fG
      fields:
        - { id: r1, key: email, value: '[[email]]' }
        - { id: r2, key: name, value: '[[name]]' }
        - { id: r3, key: company, value: '[[organization]]' }
      groups:
        - '123456789'
```

## How it works

![A visitor submits a form, the connector maps it, and a queued job subscribes them in MailerLite](https://raw.githubusercontent.com/concept7/statamic-mailerlite-connector/0.x/art/how-it-works.png)

When a submission is finalized (not for spam), every matching MailerLite connection queues a job. The job resolves the mapped values, leaves out empty ones, and calls MailerLite's [create or update subscriber](https://developers.mailerlite.com/docs/subscribers.html#create-upsert-subscriber) endpoint through the [MailerLite PHP SDK](https://github.com/mailerlite/mailerlite-php). Existing subscribers are updated and added to the groups. For submissions from the site, the visitor's IP address is sent along.

| MailerLite response | What happens |
|---|---|
| Success | Done |
| Validation error (422) | Logged with the rejected field names, not retried |
| Rate limited (429) | Retried after the `Retry-After` delay |
| Refused key (401/403) or another client error | Logged, not retried |
| Server error (5xx) or network error | Retried up to 3 times |

Submission values are never written to the log. The queued job is encrypted.

## Testing

```bash
composer test
composer analyse
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Credits

- [Jan Henk Hazelaar](https://github.com/jhhazelaar)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
