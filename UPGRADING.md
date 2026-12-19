# Upgrade Guide

## From 0.7.x to the current release

### Database migrations

**No new migrations are required.** The `tg_users` migration and table schema are
unchanged compared to `0.7.0`.

### Configuration

There are no mandatory config changes — all new settings have safe defaults if
they are absent from an already published `config/telepath.php`:

- `log_api_calls` — defaults to `false` (API logging disabled);
- `http.timeout`, `http.download_timeout`, `http.connect_timeout` — default to
  `30`, `120`, `5` seconds;
- `async_queue`, `async_timeout`, `async_tries`, `async_backoff` — optional
  queue settings.

You may republish or manually merge the config file to configure these keys:

```bash
php artisan vendor:publish --tag="telepath-config" --force
```

Legacy published configs may contain `'chat_id_fallback' => (int) env(...)`
which turns an unset value into `0`. The package now normalizes `0` to `null`,
so old configs will not try to send error reports to chat `0`.

### Data / cache compatibility

- **Callback data is compatible:** `Hasher::shortHash()` is unchanged, so inline
  keyboards created before the upgrade continue to route correctly.
- **`Hasher::encrypt()` format changed** from reversible base62 to Laravel
  `Crypt` (AES + MAC). `Hasher::decrypt()` transparently decrypts both new values
  and legacy base62 values, so existing stored data keeps working.
- **Long-polling offset:** offsets are now persisted in the cache store specified
  by `telepath.store` under `telepath.offset.{profile}.{tokenHash}`. If no key
  exists yet, polling starts from the profile `offset` value.
- **Async queue jobs:** new jobs carry queue settings (`timeout`, `tries`,
  `backoff`). Existing queued jobs remain unserializable-compatible.

### Dependency upgrades

- `phptg/bot-api` is updated to `^0.25`. If your own handlers use phptg types or
  methods directly, check the upstream breaking changes for 0.23–0.25 (notably
  reordered `Send*` arguments and `getMe()` returning `BotFullInfo`).
- `laravel/framework` is required as `^12.0 || ^13.0`.

## From 0.6.x and older

### Database migrations

Starting with `0.7.0` the package replaced the old `telepath_stored_updates`
table with the `tg_users` table used by `TelegramGuard` and
`TelegramUserAuthorizationMiddleware`.

If you are upgrading from `0.6.x` or older, publish and run the new migration:

```bash
php artisan vendor:publish --tag="telepath-migrations"
php artisan migrate
```

The old `telepath_stored_updates` table is no longer used by the package and can
be dropped manually after upgrading if nothing else depends on it.

### Configuration

Compare your published `config/telepath.php` with the current package config and
merge the missing sections:

- `hook.secret` / `TELEPATH_SECRET` is required for webhook secret validation;
- `store` (cache store for offset/async state);
- `profiles.default` fields: `token`, `limit`, `parse_mode`,
  `repeat_after_exception`, `timeout_after_exception`, `whitelist`, `blacklist`,
  `chat_id_fallback`;
- old top-level `token`, `conversation.storage`, `conversation.enabled`, and
  profile `admins` / `banned` keys are no longer used by the current release.

Republishing overwrites `config/telepath.php`, so merge the values manually if
you have custom settings:

```bash
php artisan vendor:publish --tag="telepath-config" --force
```

### Dependencies and API

- `vjik/telegram-bot-api` was replaced by `phptg/bot-api` (starting with `0.4.0`).
  Update handler type-hints/imports from `Vjik\TelegramBot\Api\*` to
  `Phptg\BotApi\*` and align with the current `phptg/bot-api` version.
- Commands and internal classes removed before `0.7.0` (conversation/promise
  generators, old drivers/app factories, `telepath:route:list` etc.) are not
  available in the current release; update routes to the `Telepath` facade API
  shown in `README.md`.
