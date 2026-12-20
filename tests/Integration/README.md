# Integration tests

The integration suite runs the package against a real Znuny. It is skipped unless `ZNUNY_INTEGRATION_URL` is set.

GitHub Actions runs it for every change to the code against Znuny 6.5, 7.0, 7.1, 7.2, 7.3 and 7.5, and once against a Znuny that does not run on UTC (`.github/workflows/integration.yml`).

## Start Znuny in Docker

Requires Docker with Compose v2. The setup builds Znuny from the release tarball on download.znuny.org and checks it against the published checksum (`docker/Dockerfile`: Debian, Apache with mod_perl). Each release gets the directory, system user and URL path it defaults to. The image is a test fixture, not a way to run Znuny.

```bash
tests/Integration/docker/setup.sh                                    # Znuny 7.5.2 on http://localhost:8080
ZNUNY_VERSION=6.5.27 tests/Integration/docker/setup.sh               # another release
ZNUNY_OTRS_TIMEZONE=Europe/Berlin tests/Integration/docker/setup.sh  # a Znuny that does not run on UTC
```

Another version needs an empty database: [stop](#stop) the running one first.

The setup creates:

- the agent `api-agent` (password `api-secret`, also in the group `timeaccounting_webservice`), the agent `api-admin` (password `admin-secret`, in the group `admin`) and the customer user `jane` (password `jane-secret`, customer `acme`);
- the ticket dynamic fields `OrderId` (text), `Tags` (multiselect with `alpha`, `beta`, `gamma`), `DueAt` (date and time) and `DueOn` (date);
- Znuny's example web services `TimeAccountingREST` and `OutOfOffice`, each with one operation and without a session route;
- the web services `GenericTicketConnectorREST` (the Ready2Adopt example; versions that do not ship it get the file of a newer release) and `GenericTicketConnectorRESTClassic` (the example from `development/webservices/`, downloaded from GitHub for the release's version);
- three web services generated with `php artisan znuny:webservice`, which the suite thereby tests too: `OperationNameREST` (routes named after the operations, as the `operation-name` preset expects), `AllOperationsREST` (the default routes plus `--also=TimeAccountingGet --also=OutOfOffice`, the latter without Znuny's inbound mapping) and `LaravelWebhook`, whose `Ticket::Generic` invoker posts every `TicketCreate` event to `http://host.docker.internal:8099/znuny/webhooks` with the header `X-Znuny-Token: integration-token`.

## Run the suite

The setup ends by printing the variables the suite reads. These are the ones of Znuny 7; Znuny 6 answers under `/otrs/` instead of `/znuny/`.

```bash
ZNUNY_INTEGRATION_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/GenericTicketConnectorREST \
ZNUNY_INTEGRATION_CLASSIC_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/GenericTicketConnectorRESTClassic \
ZNUNY_INTEGRATION_OPERATION_NAME_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/OperationNameREST \
ZNUNY_INTEGRATION_TIME_ACCOUNTING_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/TimeAccountingREST \
ZNUNY_INTEGRATION_OUT_OF_OFFICE_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/OutOfOffice \
ZNUNY_INTEGRATION_ALL_OPERATIONS_URL=http://localhost:8080/znuny/nph-genericinterface.pl/Webservice/AllOperationsREST \
ZNUNY_INTEGRATION_USERNAME=api-agent \
ZNUNY_INTEGRATION_PASSWORD=api-secret \
ZNUNY_INTEGRATION_ADMIN_USERNAME=api-admin \
ZNUNY_INTEGRATION_ADMIN_PASSWORD=admin-secret \
ZNUNY_INTEGRATION_CUSTOMER_USER=jane \
ZNUNY_INTEGRATION_CUSTOMER_PASSWORD=jane-secret \
ZNUNY_INTEGRATION_WEBHOOK_LISTEN=0.0.0.0:8099 \
vendor/bin/phpunit --testsuite Integration
```

Only `ZNUNY_INTEGRATION_URL`, `ZNUNY_INTEGRATION_USERNAME` and `ZNUNY_INTEGRATION_PASSWORD` are required; tests that need another variable are skipped without it. Against your own Znuny the tests expect the queue `Raw`, the states `new` and `open`, the priority `3 normal` and the dynamic fields above. Set `ZNUNY_INTEGRATION_TIMEZONE` if its `OTRSTimeZone` is not UTC; the setup prints the value to use.

With `ZNUNY_INTEGRATION_WEBHOOK_LISTEN`, the webhook test serves `tests/Integration/webhook-server.php` (a Laravel application with the package's webhook endpoint) on that address with `php -S`, creates a ticket and waits for the `ZnunyWebhookReceived` event. Znuny must reach the address as `host.docker.internal:8099`.

## Capture a webhook payload

To inspect the raw requests of the `LaravelWebhook` web service instead:

```bash
php -S 0.0.0.0:8099 tests/Integration/docker/capture.php
# create a ticket, e.g. by running the suite without ZNUNY_INTEGRATION_WEBHOOK_LISTEN, then inspect tests/Integration/docker/captured/
```

## Stop

```bash
docker compose -p laravel-znuny-integration -f tests/Integration/docker/docker-compose.yml down -v
```
