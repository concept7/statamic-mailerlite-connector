# Changelog

All notable changes to `statamic-mailerlite-connector` will be documented in this file.

## 0.1.0 - 2026-12-02

First release: a MailerLite connector for Statamic 6.44+ form connectors.

- Connect a form to MailerLite on its **Connect** tab, with conditions and on/off like every connection.
- Map MailerLite subscriber fields to submission values with `@` mentions, and pick the groups subscribers are added to.
- The API key is an addon setting.
- Subscribers are created or updated through the MailerLite PHP SDK from a queued, encrypted job. Rate limits and server errors are retried; validation errors and a refused key are logged without submission values.
