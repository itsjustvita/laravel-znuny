# Changelog

All notable changes to this project are documented in this file. The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.2] - 2026-12-20

Znuny 7.5 and PHP 8.6. The package's API is unchanged.

### Added

- Znuny 7.5 is tested: CI runs the integration suite against Znuny 7.5.2, and against 6.5.27 for the 6.5 line. The package's requests needed no change; Znuny 7.5 ships the same ten operations.
- PHP 8.6 is tested, with Laravel 13.
- The README says what Znuny 6.5.27 and 7.5.1 no longer accept from a customer user in `TicketCreate` and `TicketUpdate`.

### Fixed

- `options.headers` also rejects the authentication headers under their second name: `X-ZNUNY-Header-UserLogin`, `-CustomerUserLogin`, `-Password` and `-SessionID`. Znuny 7.5 reads them in addition to `X-OTRS-Header-*` and lets them win, so a configured one would have replaced the authentication of the connection. The package keeps sending `X-OTRS-Header-*`, which every Znuny version reads.
- The package names what Znuny 7.5 renamed. The hint of `znuny:test-connection` and the error for an invalid `timezone` say `ZnunyTimeZone` (`OTRSTimeZone` before Znuny 7.5), and `znuny:webservice` prints the import command with `bin/znuny.Console.pl` (`bin/otrs.Console.pl` before Znuny 7.5). The README and the comments of the config file follow; their example URLs use `/znuny/`, the path a Znuny 7 answers under by default, and say where it is `/otrs/`.

### Changed

- The integration suite builds Znuny from the official release tarball (`tests/Integration/docker/Dockerfile`) instead of pulling a community image: that image's project has been archived and has neither Znuny 7.5 nor 6.5.27. Every release runs in the directory and under the URL path it defaults to, so CI covers `/znuny/` as well as `/otrs/`. A CI job now fails when a test of the suite is skipped.

## [1.0.1] - 2026-11-27

### Security

- The parameters that carry a password, a session ID, the settings of a connection or a prepared request are marked `#[\SensitiveParameter]`. A stack trace of one of the package's failures, and an error reporter that records the arguments of each call, now shows a placeholder for them instead of the value. Until now the arguments of the package's own calls could hold the password or the session ID where PHP records arguments (`zend.exception_ignore_args` off, as in PHP's development settings).

### Changed

- The test of the public API also pins which public members of the public classes are `@internal`, so that the stability promise cannot shrink or grow in passing.

## [1.0.0] - 2026-11-27

The first stable release. It removes what 0.4.0 deprecated, corrects the API before it is frozen and says what semantic versioning covers from now on. See [UPGRADE.md](UPGRADE.md). The code is that of 1.0.0-rc.1.

### Added

- A "Stability" section in the README: what a minor release will not break, what is not covered, and the policy for deprecations and supported versions. Classes outside the promise are marked `@internal`, and a test fails when a new class is neither public nor internal.
- Ticket IDs can be integers in every method of `tickets()`.
- `Znuny::partialMock()` and Laravel's `partialMock()` work for the manager.
- `SECURITY.md`, `CONTRIBUTING.md`, issue templates and a pull request template.

### Changed

- **Breaking:** a setting that is null or blank counts as not set everywhere. An empty `ZNUNY_SEARCH_LIMIT=` is the default of 500 instead of switching the limit off (`null` still does); an empty `ZNUNY_LOGGING_ENABLED=` no longer switches logging off; empty `ZNUNY_AUTH=`, `ZNUNY_USER_TYPE=` and `ZNUNY_AUTH_TRANSPORT=` take their defaults instead of failing; switches read `"off"` and `"no"` as off.
- **Breaking:** `HistoryEntry::$createTime` is `$created` and `$createBy` is `$createdBy`.
- **Breaking:** every data object throws an `Error` for an undefined property, as `Ticket` did. A renamed property's message names the new one, and it fails wherever it is read, also with `??`, `data_get()` and collection helpers such as `pluck()` and `sortBy()`, instead of reading as null.
- **Breaking:** `lazy()` returns a `LazyCollection` instead of a `Generator`.
- **Breaking:** `users()->outOfOffice()` is `users()->updateOutOfOffice()`.
- **Breaking:** the password and the request options of a connection are no longer public properties of `ConnectionConfig`, so that logging or dumping `settings()` does not write them out.
- **Breaking:** a custom operation is repeated after timeouts and server errors on a `GET` route only; the package no longer keeps a list of custom reading operations. The `operation-name` preset no longer contains the `QueueGet` route.
- **Breaking:** `cert` and `ssl_key` in `options` must name existing files, `headers` must map names to values, and `Content-Type` cannot be configured. An option that is null or blank counts as not set; in a connection it removes the global option.
- **Breaking:** `session()->user()` throws a `ZnunyServerException` when Znuny sends no session data.
- `users()->updateOutOfOffice()` trims `login`, `email` and `search` and refuses a range whose start is after its end.
- `Znuny::fake()` ignores `options` and `verify_ssl`: files that only exist in production do not stop a test.
- `composer.json` no longer sets `minimum-stability: dev`.

### Removed

- **Breaking:** the lookups deprecated in 0.4.0: `Znuny::queues()`, `states()`, `priorities()`, `types()`, `customers()`, `flush()`, `flushAll()`, the command `znuny:cache-clear`, the `cache` config block, the classes behind them, and `QueueNotFoundException` and `CustomerNotFoundException`. Custom operations are called with `Znuny::call()`; their not-found errors raise `ZnunyNotFoundException`.

### Fixed

- A failure the package handles itself is no longer logged as an error and no longer fires `ZnunyRequestFailed`: a rejected batch that `findMany()` splits, a new ticket that cannot be read back after `save()`, a session already gone at `logout()`, and a dropped session during `session()->user()` in credentials mode. A failing call made by an event listener is still reported.

## [0.4.0] - 2026-11-27

Every operation Znuny ships now has a typed method, tested against Znuny 6.5 to 7.3. What does not rest on stock Znuny is deprecated. Four breaking changes; see [UPGRADE.md](UPGRADE.md).

### Added

- `Znuny::session()->user()`: the user of the connection (`SessionGet`) as a `SessionUser` with `id`, `login`, `firstName`, `lastName`, `fullName`, `email`, `type` and every other session value. Secrets in the session data (a customer's password hash, two-factor keys, passwords inside the customer backend's configuration) are left out of the object and redacted in logs and events.
- `Znuny::session()->logout()` (`SessionRemove`): ends the session in Znuny; the next call logs in again.
- `Znuny::timeAccounting()->entries($login, $from, $until)` (`TimeAccountingGet`): the time units an agent booked, as `TimeAccountingEntry` objects.
- `Znuny::users()->setOutOfOffice()`, `clearOutOfOffice()` and `outOfOffice()` (`OutOfOffice`). The request works with Znuny's own `OutOfOffice` web service and with a generated one.
- `php artisan znuny:webservice --also=TimeAccountingGet --also=OutOfOffice` adds the two operations, which Znuny ships in web services of their own, to the generated web service.
- Dates in dynamic fields: a `DateTimeInterface` is sent in Znuny's format and time zone on create, update and in `whereDynamicField()`. New validation types `date` and `datetime`; a field declared `date` is sent as a day. `$ticket->dynamicField('Name')` returns a dynamic field by name, `->date()` reads its value as a `CarbonImmutable`.
- `options` on a connection and under `http`: Guzzle request options for a proxy, a client certificate, extra headers or HTTP authentication (`proxy`, `cert`, `ssl_key`, `headers`, `auth`, `force_ip_resolve`, `version`). Other options are rejected, so they cannot weaken certificate verification or the timeouts, and so are the `X-OTRS-Header-*` authentication headers, which Znuny would read over the package's own authentication.
- `Znuny::fakeSessionUser()` builds a `SessionGet` response for tests.
- A route placeholder such as `:SessionID` is filled from the authentication when the payload has no value for it, so `Znuny::call('SessionGet')` describes the connection's own session.
- The README lists which Znuny operation each method uses, the web service Znuny ships it in and the permission it needs.

### Changed

- **Breaking:** `paginate()` without a page returns the page of the current request (`?page=`) instead of page 1.
- **Breaking:** `TimeAccountingGet.NoPermission` and the `OutOfOffice.AuthFail` answers for a user who may not call the operation raise `ZnunyAccessDeniedException`.
- **Breaking:** a `DateTimeInterface` as dynamic field value is sent as `Y-m-d H:i:s` in Znuny's time zone instead of an ISO 8601 string, which Znuny rejected.
- `TimeAccountingGet` is repeated after timeouts and server errors, like the other reading operations.
- A session ID or password that Znuny repeats in an error message is replaced with `[REDACTED]` in exception messages, logs and events.
- The integration suite sets up Znuny's `TimeAccountingREST` and `OutOfOffice` web services, a generated web service with all ten operations, an administrator and dynamic fields of type Date and Date / Time, and pins what Znuny itself answers for the operations the package wraps.

### Deprecated

- `Znuny::queues()`, `states()`, `priorities()`, `types()`, `customers()`, `flush()`, `flushAll()`, `znuny:cache-clear` and the `cache` config block. They need operations Znuny does not ship. They work until 1.0 and trigger a deprecation notice; UPGRADE.md lists the replacements.

### Removed

- **Breaking:** `Ticket::$customerUserID`, deprecated since 0.3.0. Use `$customerUserId`.

## [0.3.2] - 2026-11-26

Fixes from a review of the whole package. The first one matters for every Laravel 13 application that uses the lookup helpers.

### Fixed

- The cached lookups (`queues()`, `states()`, `priorities()`, `types()`) failed with a `TypeError` on every cache hit in Laravel 13 applications, which by default read no objects back from the cache (`cache.serializable_classes`). The lists are now cached as plain rows. Entries cached by an earlier release are replaced on first use.
- `create()->save()` no longer fails after Znuny created the ticket. When the new ticket cannot be read back, for example because the user may create tickets in a queue but not read them, `save()` returns it with its ID, its number and the attributes that were sent, logs a warning and fires `ZnunyTicketCreated`. It used to throw, which made applications create the ticket again.
- Several `whereDynamicField()` conditions on one field are all sent, as Znuny combines them with AND. The second call used to replace the first, so a range lost its lower bound.
- A blank session lifetime, such as `ZNUNY_SESSION_TTL=` in `.env`, no longer means 0, which made every request log in again. A blank `ZNUNY_CACHE_ENABLED=` no longer switches the lookup cache off, and the cache switch reads `"false"`, `"off"` and `"no"` as off.
- Number settings that are no numbers (`timeout`, `connect_timeout`, `retries`, `retry_delay`, `batch_size`, `session.ttl`) are rejected with a `ZnunyConfigurationException`. They used to become 0, which for a timeout means waiting forever.
- `paginate()` treats a page below 1 as the first page instead of returning tickets from the end of the result, and the paginator's links point to the current URL instead of `/`.
- An expired session that the package replaces is no longer logged as an error and no longer fires `ZnunyRequestFailed`. Znuny drops a session after two hours without a request, so this happened regularly. It is logged as information, and `ZnunySessionRefreshed` still fires.
- The README, the config file and `znuny:cache-clear` no longer say that customer users are cached. `customers()->find()` always asked Znuny; the unused `cache.ttl.customers` setting is gone from the config file.

## [0.3.1] - 2026-11-07

Small fixes: a blank timeout no longer waits forever, plus four fixes from the review of 0.3.0.

### Fixed

- A blank timeout setting, such as `ZNUNY_TIMEOUT=` in `.env`, no longer means a timeout of 0, which waits forever. Blank numbers in the connection and `http` settings count as not set, so the defaults apply (30 seconds, 3 seconds to connect).
- `Znuny::fake()` applies a connection's settings as a real connection does. It used to drop null and blank values, so `'search_limit' => null` did not switch the limit off and faked searches with more than 500 tickets threw.
- `znuny:webservice` refuses text that is not valid UTF-8 and names the value, instead of writing an empty or broken value into the definition.
- `znuny:webservice --output` names the URL Znuny will send webhooks to, and the command warns when the webhook host is the machine Znuny runs on, such as `localhost` from a default `APP_URL`.
- The README says that `findByNumber()` against `Znuny::fake()` needs the faked ticket's exact ticket number.

## [0.3.0] - 2026-11-07

Convenience features and an API cleanup. Four breaking changes, each of which fails loudly; see [UPGRADE.md](UPGRADE.md).

### Added

- Search: every builder method can be called on `Znuny::tickets()` directly; named filters `whereTicketNumber()`, `whereTitle()`, `whereType()`, `whereTypeId()`, `whereStateId()`, `wherePriorityId()`, `whereOwnerId()`, `whereResponsibleId()`, `whereCustomerUser()`, `whereLock()`, `whereService()`, `whereSla()`, `whereClosedAfter()`/`Before()`, `wherePendingAfter()`/`Before()`, `whereFullText()`, `includeArchived()`, `onlyArchived()`; `count()`.
- `tickets()->findByNumber()`: an exact lookup by the ticket number customers see, safe for numbers they enter.
- Raw `TicketGet` parameters: `find(..., options: [...])`, `findMany(..., options: [...])` and `withOptions()` for searches.
- Ticket actions: `lock()`, `unlock()`, `assign()`, `move()`, `setPending()`.
- A `pendingTime` in `create()` and `update()` can be a `DateTimeInterface`; it is converted to Znuny's time zone. `Ticket::$pendingUntil`.
- `Attachment::fromUploadedFile()` and `Attachment::fromStorage()`.
- `Znuny::fake()` for application tests: responses per operation, `Znuny::fakeTickets()`, `Znuny::sequence()`, `assertCalled()`, `assertCalledTimes()`, `assertNotCalled()`, `assertNothingCalled()` and `recorded()`.
- `php artisan znuny:webservice`: generates the Znuny web service definition for a connection's routes, optionally with a webhook requester. The integration setup uses it, so CI imports generated definitions into every supported Znuny version.

### Changed

- **Breaking:** the search limit is on by default (500): a search without `limit()` that matches more tickets throws a `ZnunySearchLimitExceededException` instead of returning Znuny's first 500. `'search_limit' => null` restores the old behaviour. A config file published with 0.2.2 keeps the limit off until one line is changed, see UPGRADE.md.
- **Breaking:** dates on `Ticket`, `Article` and `HistoryEntry` are `CarbonImmutable`.
- **Breaking:** `Ticket::$customerUserID` is renamed to `$customerUserId`; the old name works with a deprecation notice until 0.4.0.
- The integration suite runs in CI against Znuny 6.5, 7.0, 7.1, 7.2 and 7.3, and against a Znuny that does not run on UTC.
- PHPDoc array types throughout the package, which passes PHPStan at level 8 now. Applications that use static analysis get more precise types.

### Removed

- **Breaking:** `ZnunyClient::request()`, deprecated since 0.2.0; use `call()`.

## [0.2.2] - 2026-11-06

Robustness fixes. See [UPGRADE.md](UPGRADE.md) for what is worth setting after the update.

### Added

- `search_limit` (`ZNUNY_SEARCH_LIMIT`; per connection or under `http`) and `ZnunySearchLimitExceededException`. Znuny cuts a search without a limit off at 500 tickets and does not say so. With a search limit, `ids()`, `get()`, `paginate()` and `lazy()` without `limit()` return every match up to that number and throw if more tickets match. It is off by default and will be on in 0.3.0; until then a search that returns exactly 500 tickets is logged as a warning.
- `session.per_host` (`ZNUNY_SESSION_PER_HOST`, default `true`), see Fixed.
- `verify_ssl` accepts the path of a CA bundle.
- `customers()->tickets($id, limit: 25)`.
- `ZnunyClient::sessionId()` is public.
- README: troubleshooting section.

### Fixed

- Hosts that share a cache store but reach Znuny from different IP addresses invalidated each other's session with every request, because Znuny binds a session to the address that created it. Each host now keeps its own session.
- `withArticle()` and `addArticle()` failed without a `contentType`, which Znuny requires. Articles are now sent as plain text by default.
- `findMany()` sent one request per ticket when Znuny rejected a batch because of a single missing ticket. It now halves the batch and fetches ticket by ticket only once eight or fewer are left.
- Nested config keys that were added after the config file was published (`http.search_limit`, `session.per_host`) had no effect, and neither had their environment variables. The `http` and `session` blocks are now merged with the package defaults.

### Security

- `verify_ssl` values that are not booleans switched certificate verification off, for example a typo or an empty environment variable. An empty value now leaves verification on, and any other value that is not the path of an existing CA bundle raises a `ZnunyConfigurationException`.

## [0.2.1] - 2026-11-06

Fixes found by the extended integration suite, which now also covers dynamic fields, the `operation-name` preset, expired sessions, customer users, webhooks end to end, the artisan commands, Znuny's validation errors and a Znuny that does not run on UTC. It runs against Znuny 6.5 and 7.3.

**If your Znuny's `OTRSTimeZone` is not UTC, set `ZNUNY_TIMEZONE` to it when you upgrade.** This also applies if 0.2.0 worked for you because your app and Znuny use the same time zone. See [UPGRADE.md](UPGRADE.md).

### Added

- Option `timezone` (`ZNUNY_TIMEZONE`, default `UTC`): Znuny's `OTRSTimeZone`, by the name Znuny shows. It can be set globally and per connection. `ZnunyWebhookReceived::ticket()` uses it and accepts another time zone as an optional argument.
- `znuny:test-connection` fetches the newest ticket and tickets from about four and eight months ago with `TicketGet` and fails with a hint when the `timezone` setting does not match their dates.
- Search: `whereLastChangedAfter()` and `whereLastChangedBefore()` for the ticket's last change time.

### Fixed

- Date filters sent dates in the app's time zone, but Znuny reads them in its own (UTC by default). In an app ahead of UTC, `whereChangedAfter(now()->subMinutes(5))` found nothing. Dates are now converted to the configured `timezone`.
- `created`, `changed` and `createTime` of `Ticket`, `Article` and `HistoryEntry` were read in the app's time zone and are now read in the configured `timezone`. Empty dates of tickets and articles are `null` instead of the current time.
- `whereChangedBefore()` matched every ticket with any history entry before the date, which includes nearly all older tickets. It now compares the ticket's last change time.

### Changed

- README: which Znuny versions ship the Ready2Adopt example web service and how to set up older ones, the routes Znuny 6.0 and OTRS 6 need, a corrected dot-notation example, and an `addArticle()` example that Znuny accepts (it needs a `contentType`).

## [0.2.0] - 2026-10-11

Works out of the box with the `GenericTicketConnectorREST` example web service that Znuny ships. See [UPGRADE.md](UPGRADE.md).

### Added

- Configurable REST routes per connection: presets `generic-ticket-connector` (default, the example web service Znuny ships), `generic-ticket-connector-classic` (the older development example) and `operation-name` (0.1 behaviour), `extends` overrides and a `POST /<Operation>` fallback.
- `Znuny::call()` for any operation, `Znuny::build()` for runtime connections, `$options` for `usingCredentials()`.
- Authentication modes `session` and `credentials`, agent or customer users, credentials via `X-OTRS-Header-*` headers.
- `tickets()->findMany()` with batched `TicketGet`, `tickets()->history()`, attachments for new tickets, articles and reads, dynamic fields in `update()`, `addArticle()` returns the article ID.
- Search: `whereChangedAfter()`, `whereChangedBefore()`, `whereDynamicField()`, `withAttachments()`, `DateTimeInterface` arguments, `asc`/`desc`.
- `attributes` with all raw Znuny fields on every DTO; more ticket and article fields; `Attachment` and `HistoryEntry` DTOs.
- Webhook endpoint with token or Basic authentication, `ZnunyWebhookReceived` event and `znuny.webhook` middleware.
- `znuny:routes` command; `znuny:test-connection` also checks routing with a `TicketSearch`.
- `ZnunyConfigurationException`, `ZnunyRouteNotFoundException`, `ZnunyAccessDeniedException` and `getHttpStatus()` on all exceptions.
- Dynamic field types `float` and `array`.
- CI for PHP 8.3–8.5 with Laravel 12 and 13, `LICENSE.md`, opt-in integration suite against Znuny in Docker.

### Changed

- **Breaking:** the default routes follow the `GenericTicketConnectorREST` example web service that Znuny ships.
- Errors are mapped from Znuny's error codes; HTTP errors without a Znuny error body throw instead of returning an empty array.
- Secrets are redacted the same way in events, logs and exceptions; `logging.log_responses` is implemented.
- `ZnunySessionRefreshed` is dispatched and carries only the connection name.

### Removed

- **Breaking:** `QueueResource::resolve()` and the `queues` config block.
- `http.pool_size`, `cache.ttl.services`, the webhook stub and `WebhookEventMapper`.

### Security

- Cached sessions and lookups are keyed by target and credentials, so a runtime connection that reuses a connection name can no longer pick up (and send elsewhere) another connection's session ID or serve another system's queues.
- Route placeholders reject `.` and `..`, which servers would normalise into another route.
- Session IDs and credentials are kept out of `ZnunyResponseReceived`, exception response bodies, transport error messages and logged paths.

### Fixed

- Without a `znuny` log channel, Laravel wrote an emergency log entry on every request; the package now registers the channel as a daily `storage/logs/znuny.log` file unless the application defines it.
- HTTP retries repeated writes after timeouts and server errors, which could create duplicate tickets when Znuny answered slowly; writes are now only repeated when no connection could be established.
- `get()`, `paginate()` and `lazy()` sent one `TicketGet` per ticket; they use batches again.
- The dynamic field validator rejected the `float` type that the generator supports.
- Missing `illuminate/pagination`, `illuminate/routing` and `illuminate/log` dependencies.

## [0.1.2] - 2026-04-24

### Fixed

- Session-expired detection for `AuthFail` errors and the `TicketGet` route with ticket ID.

## [0.1.1] - 2026-04-13

### Fixed

- `znuny:test-connection` only calls `SessionCreate`; unique cache keys for runtime credentials; `CustomerUserID` read/write mapping; configurable article and dynamic field loading in the search builder; facade annotations.

## [0.1.0] - 2026-04-10

- Initial release.

[Unreleased]: https://github.com/itsjustvita/laravel-znuny/compare/v1.0.2...HEAD
[1.0.2]: https://github.com/itsjustvita/laravel-znuny/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/itsjustvita/laravel-znuny/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/itsjustvita/laravel-znuny/compare/v0.4.0...v1.0.0
[0.4.0]: https://github.com/itsjustvita/laravel-znuny/compare/v0.3.2...v0.4.0
[0.3.2]: https://github.com/itsjustvita/laravel-znuny/compare/v0.3.1...v0.3.2
[0.3.1]: https://github.com/itsjustvita/laravel-znuny/compare/v0.3.0...v0.3.1
[0.3.0]: https://github.com/itsjustvita/laravel-znuny/compare/v0.2.2...v0.3.0
[0.2.2]: https://github.com/itsjustvita/laravel-znuny/compare/v0.2.1...v0.2.2
[0.2.1]: https://github.com/itsjustvita/laravel-znuny/compare/v0.2.0...v0.2.1
[0.2.0]: https://github.com/itsjustvita/laravel-znuny/compare/v0.1.2...v0.2.0
[0.1.2]: https://github.com/itsjustvita/laravel-znuny/compare/v0.1.1...v0.1.2
[0.1.1]: https://github.com/itsjustvita/laravel-znuny/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/itsjustvita/laravel-znuny/releases/tag/v0.1.0
