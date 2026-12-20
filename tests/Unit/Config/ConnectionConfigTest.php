<?php

namespace ItsJustVita\LaravelZnuny\Tests\Unit\Config;

use DateTimeImmutable;
use DateTimeZone;
use ItsJustVita\LaravelZnuny\Config\ConnectionConfig;
use ItsJustVita\LaravelZnuny\Exceptions\ZnunyConfigurationException;
use ItsJustVita\LaravelZnuny\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ConnectionConfigTest extends TestCase
{
    private function make(array $overrides = [], array $http = []): ConnectionConfig
    {
        return ConnectionConfig::fromArray('default', array_merge([
            'base_url' => 'https://znuny.test/otrs/nph-genericinterface.pl/Webservice/Test/',
            'username' => 'agent',
            'password' => 'secret',
        ], $overrides), $http);
    }

    public function test_minimal_config_uses_documented_defaults(): void
    {
        $config = $this->make();

        $this->assertSame('default', $config->name);
        $this->assertSame('https://znuny.test/otrs/nph-genericinterface.pl/Webservice/Test', $config->baseUrl);
        $this->assertSame('generic-ticket-connector', $config->routes->preset());
        $this->assertSame('session', $config->auth);
        $this->assertSame('agent', $config->userType);
        $this->assertSame('auto', $config->authTransport);
        $this->assertTrue($config->verifySsl);
        $this->assertSame(30, $config->timeout);
        $this->assertSame(3, $config->connectTimeout);
        $this->assertSame(3, $config->retries);
        $this->assertSame(100, $config->retryDelay);
        $this->assertSame(50, $config->batchSize);
        $this->assertSame(500, $config->searchLimit);
        $this->assertSame('UTC', $config->timezone);
        $this->assertTrue($config->usesSession());
        $this->assertSame('UserLogin', $config->loginKey());
    }

    public function test_connection_values_override_global_http_values(): void
    {
        $config = $this->make(['retries' => 1, 'batch_size' => 10], ['retries' => 5, 'retry_delay' => 250, 'batch_size' => 20]);

        $this->assertSame(1, $config->retries);
        $this->assertSame(250, $config->retryDelay);
        $this->assertSame(10, $config->batchSize);
    }

    public function test_blank_numbers_count_as_not_set(): void
    {
        // An empty variable in .env, e.g. ZNUNY_TIMEOUT=, arrives as a blank string; a timeout of 0 would wait forever.
        $config = $this->make(
            ['timeout' => '', 'connect_timeout' => ' ', 'retries' => '', 'retry_delay' => '', 'batch_size' => ''],
            ['retries' => 5, 'retry_delay' => '', 'batch_size' => ''],
        );

        $this->assertSame(30, $config->timeout);
        $this->assertSame(3, $config->connectTimeout);
        $this->assertSame(5, $config->retries);
        $this->assertSame(100, $config->retryDelay);
        $this->assertSame(50, $config->batchSize);
    }

    /**
     * @return array<string, array{0: string, 1: mixed, 2: string}>
     */
    public static function noNumbers(): array
    {
        return [
            'a word as timeout' => ['timeout', 'abc', 'abc'],
            'a unit as connect timeout' => ['connect_timeout', '5s', '5s'],
            'a word as retries' => ['retries', 'many', 'many'],
            'a boolean as retry delay' => ['retry_delay', true, 'true'],
            'a list as batch size' => ['batch_size', [50], 'array'],
        ];
    }

    /**
     * Cast to a number, "abc" would be a timeout of 0, which waits forever.
     */
    #[DataProvider('noNumbers')]
    public function test_number_settings_that_are_no_numbers_are_rejected(string $key, mixed $value, string $shown): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage("Znuny connection [default] has invalid [{$key}] value [{$shown}]. Use a whole number.");

        $this->make([$key => $value]);
    }

    public function test_numbers_may_be_numeric_strings(): void
    {
        $config = $this->make(['timeout' => '45', 'connect_timeout' => ' 5 ', 'retries' => '0'], ['retry_delay' => '250']);

        $this->assertSame(45, $config->timeout);
        $this->assertSame(5, $config->connectTimeout);
        $this->assertSame(0, $config->retries);
        $this->assertSame(250, $config->retryDelay);
    }

    public function test_http_options_of_the_connection_replace_the_global_ones_key_by_key(): void
    {
        $config = $this->make(
            ['options' => ['proxy' => 'http://proxy.a:3128']],
            ['options' => ['proxy' => 'http://proxy.global:3128', 'force_ip_resolve' => 'v4']],
        );

        $this->assertSame(['proxy' => 'http://proxy.a:3128', 'force_ip_resolve' => 'v4'], $config->options());
        $this->assertSame([], $this->make()->options());
        $this->assertSame([], $this->make(['options' => null], ['options' => []])->options());
    }

    public function test_every_accepted_http_option_is_kept(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'znuny-cert-');

        try {
            $options = [
                'proxy' => 'http://proxy.internal:3128',
                'cert' => [$file, 'passphrase'],
                'ssl_key' => $file,
                'headers' => ['X-Forwarded-Auth' => 'abc'],
                'auth' => ['user', 'password'],
                'force_ip_resolve' => 'v4',
                'version' => '1.1',
            ];

            $this->assertSame($options, $this->make(['options' => $options])->options());
            $this->assertSame(array_keys($options), ConnectionConfig::HTTP_OPTIONS);
        } finally {
            unlink($file);
        }
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function refusedOptions(): array
    {
        $accepted = 'Accepted: proxy, cert, ssl_key, headers, auth, force_ip_resolve, version.';

        return [
            'curl' => [['curl' => [64 => false]], '[curl]. '.$accepted],
            'stream_context' => [['stream_context' => []], '[stream_context]. '.$accepted],
            'handler' => [['handler' => 'x'], '[handler]. '.$accepted],
            'base_uri' => [['base_uri' => 'https://evil.test'], '[base_uri]. '.$accepted],
            'verify' => [['verify' => false], 'Use [verify_ssl] instead.'],
            'timeout' => [['timeout' => 0], 'Use [timeout] instead.'],
            'connect_timeout' => [['connect_timeout' => 0], 'Use [connect_timeout] instead.'],
            'a string from .env' => ['proxy=http://proxy.internal:3128', 'must be an array of named options'],
            'a list without names' => [['http://proxy.internal:3128'], 'must be an array of named options'],
            'headers that are no array' => [['headers' => 'X-Api: 1'], '[headers] in [options] must be an array'],
            'headers as a list of lines' => [['headers' => ['X-Api: 1']], 'must map header names to values'],
            'the content type' => [['headers' => ['Content-Type' => 'text/plain']], 'cannot set the header [Content-Type]'],
            'the content type in lower case' => [['headers' => ['content-type' => 'text/plain']], 'cannot set the header [content-type]'],
            'a certificate that does not exist' => [['cert' => '/no/such/file.pem'], 'the [cert] file [/no/such/file.pem]'],
            'a key that does not exist' => [['ssl_key' => ['/no/such/key.pem', 'passphrase']], 'the [ssl_key] file [/no/such/key.pem]'],
            'a certificate that is no path' => [['cert' => 42], 'the [cert] file'],
            // Znuny reads these headers into the request, over the body the package sends.
            'the password header' => [['headers' => ['X-OTRS-Header-Password' => 'x']], 'cannot set the header [X-OTRS-Header-Password]'],
            'the session header in lower case' => [['headers' => ['x-otrs-header-sessionid' => 'x']], 'cannot set the header [x-otrs-header-sessionid]'],
            'the login header' => [['headers' => ['X-OTRS-Header-UserLogin' => 'x']], 'cannot set the header [X-OTRS-Header-UserLogin]'],
            'the customer login header' => [['headers' => ['X-OTRS-Header-CustomerUserLogin' => 'x']], 'cannot set the header [X-OTRS-Header-CustomerUserLogin]'],
            // Znuny 7.5 reads them under a second name as well, and that one wins.
            'the password header by its Znuny 7.5 name' => [['headers' => ['X-ZNUNY-Header-Password' => 'x']], 'cannot set the header [X-ZNUNY-Header-Password]'],
            'the session header by its Znuny 7.5 name in lower case' => [['headers' => ['x-znuny-header-sessionid' => 'x']], 'cannot set the header [x-znuny-header-sessionid]'],
            'the login header by its Znuny 7.5 name' => [['headers' => ['X-ZNUNY-Header-UserLogin' => 'x']], 'cannot set the header [X-ZNUNY-Header-UserLogin]'],
            'the customer login header by its Znuny 7.5 name' => [['headers' => ['X-ZNUNY-Header-CustomerUserLogin' => 'x']], 'cannot set the header [X-ZNUNY-Header-CustomerUserLogin]'],
        ];
    }

    /**
     * Anything else could switch off certificate verification or the timeouts.
     */
    #[DataProvider('refusedOptions')]
    public function test_other_http_options_are_refused(mixed $options, string $hint): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage($hint);

        $this->make(['options' => $options]);
    }

    public function test_headers_may_be_null(): void
    {
        $this->assertSame(['proxy' => 'http://proxy.a:3128'], $this->make(['options' => ['proxy' => 'http://proxy.a:3128', 'headers' => null]])->options());
        $this->assertSame([], $this->make(['options' => ['headers' => []]])->options()['headers']);
    }

    public function test_an_option_that_is_null_or_blank_counts_as_not_set(): void
    {
        // What 'cert' => env('ZNUNY_CLIENT_CERT') gives without the variable, or with an empty one.
        $options = ['cert' => null, 'ssl_key' => '', 'proxy' => '  ', 'headers' => null, 'auth' => null];

        $this->assertSame([], $this->make(['options' => $options])->options());
        $this->assertSame([], $this->make([], ['options' => $options])->options());
    }

    public function test_a_connections_blank_option_removes_the_global_one(): void
    {
        $config = $this->make(
            ['options' => ['proxy' => null, 'headers' => null, 'version' => '']],
            ['options' => ['proxy' => 'http://proxy.global:3128', 'headers' => ['X-Global' => '1'], 'version' => '1.1', 'force_ip_resolve' => 'v4']],
        );

        $this->assertSame(['force_ip_resolve' => 'v4'], $config->options());
    }

    public function test_the_password_and_the_request_options_are_not_readable_properties(): void
    {
        $config = $this->make(['password' => 'top-secret', 'options' => ['auth' => ['proxyuser', 'proxy-secret']]]);

        // Someone who logs or dumps the settings of a connection must not write its secrets out.
        $this->assertStringNotContainsString('secret', (string) json_encode($config));
        $this->assertStringNotContainsString('secret', print_r($config, true));
        $this->assertArrayNotHasKey('password', get_object_vars($config));
        $this->assertArrayNotHasKey('options', get_object_vars($config));
        $this->assertSame('top-secret', $config->password());
        $this->assertSame(['auth' => ['proxyuser', 'proxy-secret']], $config->options());
        $this->assertSame('agent', $config->username);
    }

    public function test_refused_options_are_refused_in_the_global_config_too(): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage('Use [verify_ssl] instead.');

        $this->make([], ['options' => ['verify' => false]]);
    }

    public function test_the_search_limit_comes_from_the_connection_then_the_http_config(): void
    {
        $this->assertSame(200, $this->make(['search_limit' => '200'], ['search_limit' => 5000])->searchLimit);
        $this->assertSame(5000, $this->make([], ['search_limit' => 5000])->searchLimit);
        $this->assertSame(5000, $this->make([], ['search_limit' => ' 5000 '])->searchLimit);
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>, 2: int|null}>
     */
    public static function searchLimits(): array
    {
        return [
            'nothing set' => [[], [], 500],
            'null on the connection switches it off' => [['search_limit' => null], [], null],
            'null on the connection wins over a global number' => [['search_limit' => null], ['search_limit' => 5000], null],
            'a global null switches it off' => [[], ['search_limit' => null], null],
            'blank on the connection is the default' => [['search_limit' => ''], [], 500],
            'blank globally is the default' => [[], ['search_limit' => ''], 500],
            'blank on the connection falls back to a global null' => [['search_limit' => ''], ['search_limit' => null], null],
            'blank on the connection falls back to a global number' => [['search_limit' => '  '], ['search_limit' => 750], 750],
            'a number on the connection wins over a global null' => [['search_limit' => 250], ['search_limit' => null], 250],
        ];
    }

    /**
     * Null is a value of its own: it switches the limit off, so no limit is sent and Znuny
     * cuts the result off at its own SearchLimit. A blank string, as an empty
     * ZNUNY_SEARCH_LIMIT= gives, counts as not set, so it cannot switch the check off by accident.
     *
     * @param  array<string, mixed>  $connection
     * @param  array<string, mixed>  $http
     */
    #[DataProvider('searchLimits')]
    public function test_search_limit_null_is_off_and_blank_is_the_default(array $connection, array $http, ?int $expected): void
    {
        $this->assertSame($expected, $this->make($connection, $http)->searchLimit);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidSearchLimits(): array
    {
        return [
            'zero' => [0],
            'negative' => [-5],
            'word' => ['unlimited'],
            'thousands separator' => ['10.000'],
            'false' => [false],
            'too large for Znuny' => [PHP_INT_MAX],
            'list' => [[500]],
        ];
    }

    #[DataProvider('invalidSearchLimits')]
    public function test_other_search_limits_are_rejected(mixed $value): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage('Znuny connection [default] has invalid [search_limit] value');

        $this->make(['search_limit' => $value]);
    }

    public function test_enum_values_are_normalised(): void
    {
        $config = $this->make(['auth' => 'Credentials', 'user_type' => 'CUSTOMER', 'auth_transport' => 'Headers']);

        $this->assertFalse($config->usesSession());
        $this->assertSame('CustomerUserLogin', $config->loginKey());
        $this->assertSame('headers', $config->authTransport);
    }

    public function test_verify_ssl_accepts_string_values(): void
    {
        $this->assertFalse($this->make(['verify_ssl' => 'false'])->verifySsl);
        $this->assertFalse($this->make(['verify_ssl' => false])->verifySsl);
        $this->assertFalse($this->make(['verify_ssl' => '0'])->verifySsl);
        $this->assertFalse($this->make(['verify_ssl' => 'off'])->verifySsl);
        $this->assertTrue($this->make(['verify_ssl' => '1'])->verifySsl);
        $this->assertTrue($this->make(['verify_ssl' => 'true'])->verifySsl);
        $this->assertTrue($this->make(['verify_ssl' => true])->verifySsl);
    }

    public function test_a_blank_verify_ssl_value_keeps_verification_on(): void
    {
        // An empty environment variable must not switch certificate verification off.
        $this->assertTrue($this->make(['verify_ssl' => ''])->verifySsl);
        $this->assertTrue($this->make(['verify_ssl' => ' '])->verifySsl);
        $this->assertTrue($this->make(['verify_ssl' => null])->verifySsl);
    }

    public function test_verify_ssl_accepts_the_path_of_a_ca_bundle(): void
    {
        $bundle = (string) tempnam(sys_get_temp_dir(), 'znuny-ca-');

        try {
            $this->assertSame($bundle, $this->make(['verify_ssl' => $bundle])->verifySsl);
            $this->assertSame(sys_get_temp_dir(), $this->make(['verify_ssl' => sys_get_temp_dir()])->verifySsl);
        } finally {
            unlink($bundle);
        }
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidVerifySslValues(): array
    {
        return [
            'typo' => ['treu'],
            'missing file' => ['/no/such/ca-bundle.pem'],
            'number' => [2],
            'list' => [['a']],
        ];
    }

    #[DataProvider('invalidVerifySslValues')]
    public function test_other_verify_ssl_values_are_rejected_instead_of_disabling_verification(mixed $value): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage('Znuny connection [default] has invalid [verify_ssl] value');

        $this->make(['verify_ssl' => $value]);
    }

    #[DataProvider('missingKeys')]
    public function test_missing_required_keys_throw(string $key): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage("Znuny connection [default] is missing [{$key}].");

        $this->make([$key => null]);
    }

    public static function missingKeys(): array
    {
        return [['base_url'], ['username'], ['password']];
    }

    public function test_invalid_enum_value_throws(): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage('Znuny connection [default] has invalid [auth] value [oauth]. Allowed: session, credentials.');

        $this->make(['auth' => 'oauth']);
    }

    public function test_the_time_zone_must_be_valid(): void
    {
        $this->assertSame('Europe/Berlin', $this->make(['timezone' => 'Europe/Berlin'])->timezone);

        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage('Znuny connection [default] has invalid [timezone] value [Mars/Olympus].');

        $this->make(['timezone' => 'Mars/Olympus']);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function timeZonesWithoutDaylightSavingRules(): array
    {
        return [
            'abbreviation' => ['CEST'],
            'offset' => ['+02:00'],
            'GMT offset' => ['GMT+2'],
        ];
    }

    #[DataProvider('timeZonesWithoutDaylightSavingRules')]
    public function test_abbreviations_and_offsets_are_not_accepted_as_time_zone(string $timezone): void
    {
        $this->expectException(ZnunyConfigurationException::class);
        $this->expectExceptionMessage("Znuny connection [default] has invalid [timezone] value [{$timezone}]. Use the IANA name of Znuny's time zone, e.g. UTC or Europe/Berlin, as its setting ZnunyTimeZone (OTRSTimeZone before Znuny 7.5) shows it");

        $this->make(['timezone' => $timezone]);
    }

    public function test_the_global_time_zone_is_used_unless_the_connection_sets_one(): void
    {
        $config = ['base_url' => 'https://znuny.test/ws', 'username' => 'agent', 'password' => 'secret'];

        $this->assertSame('Europe/Berlin', ConnectionConfig::fromArray('default', $config, [], 'Europe/Berlin')->timezone);
        $this->assertSame('Asia/Tokyo', ConnectionConfig::fromArray('default', $config + ['timezone' => 'Asia/Tokyo'], [], 'Europe/Berlin')->timezone);
        $this->assertSame('UTC', ConnectionConfig::fromArray('default', $config)->timezone);
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: int, 3: int}> name, zone used, winter and summer offset in hours
     */
    public static function legacyZoneNames(): array
    {
        return [
            'CET' => ['CET', 'Europe/Brussels', 1, 2],
            'MET' => ['MET', 'Europe/Brussels', 1, 2],
            'EET' => ['EET', 'Europe/Athens', 2, 3],
            'WET' => ['WET', 'Europe/Lisbon', 0, 1],
            'EST' => ['EST', 'America/Panama', -5, -5],
            'MST' => ['MST', 'America/Phoenix', -7, -7],
            'HST' => ['HST', 'Pacific/Honolulu', -10, -10],
        ];
    }

    /**
     * Znuny offers these names for its time zone, but PHP reads them as fixed offsets without daylight saving time.
     */
    #[DataProvider('legacyZoneNames')]
    public function test_legacy_zone_names_znuny_offers_are_mapped_to_their_region(string $name, string $zone, int $winter, int $summer): void
    {
        $timezone = new DateTimeZone($this->make(['timezone' => $name])->timezone);

        $this->assertSame($zone, $timezone->getName());
        $this->assertSame($winter * 3600, $timezone->getOffset(new DateTimeImmutable('2026-01-15 12:00:00 UTC')));
        $this->assertSame($summer * 3600, $timezone->getOffset(new DateTimeImmutable('2026-07-15 12:00:00 UTC')));
    }

    public function test_a_blank_connection_time_zone_falls_back_to_the_global_one(): void
    {
        $config = ['base_url' => 'https://znuny.test/ws', 'username' => 'agent', 'password' => 'secret'];

        $this->assertSame('Europe/Berlin', ConnectionConfig::fromArray('default', $config + ['timezone' => ''], [], 'Europe/Berlin')->timezone);
        $this->assertSame('Europe/Berlin', ConnectionConfig::fromArray('default', $config + ['timezone' => ' '], [], 'Europe/Berlin')->timezone);
        $this->assertSame('Europe/Berlin', ConnectionConfig::fromArray('default', $config + ['timezone' => null], [], 'Europe/Berlin')->timezone);
    }

    public function test_iana_time_zone_names_are_accepted(): void
    {
        $this->assertSame('America/Argentina/Buenos_Aires', $this->make(['timezone' => ' America/Argentina/Buenos_Aires '])->timezone);
        $this->assertSame('Etc/GMT-2', $this->make(['timezone' => 'Etc/GMT-2'])->timezone);
        $this->assertSame('UTC', $this->make(['timezone' => ''])->timezone);
        $this->assertSame('UTC', $this->make(['timezone' => null])->timezone);
    }

    public function test_published_config_file_defaults(): void
    {
        $config = require __DIR__.'/../../../config/znuny.php';

        $this->assertSame('generic-ticket-connector', $config['connections']['default']['routes']);
        $this->assertSame('UTC', $config['timezone']);
        $this->assertArrayNotHasKey('timezone', $config['connections']['default']);
        $this->assertSame(50, $config['http']['batch_size']);
        $this->assertSame(500, $config['http']['search_limit']);
        $this->assertTrue($config['session']['per_host']);
        $this->assertArrayNotHasKey('pool_size', $config['http']);
        $this->assertArrayNotHasKey('queues', $config);
        $this->assertArrayNotHasKey('cache', $config);
        $this->assertSame('token', $config['webhooks']['auth']['type']);
    }

    public function test_identity_keys_depend_on_target_and_credentials(): void
    {
        $key = $this->make()->identityKey('app-key');

        $this->assertSame($key, $this->make()->identityKey('app-key'));
        $this->assertStringStartsWith('default:', $key);
        $this->assertStringNotContainsString('secret', $key);
        $this->assertNotSame($key, $this->make(['base_url' => 'https://other.test/Webservice/Test'])->identityKey('app-key'));
        $this->assertNotSame($key, $this->make(['username' => 'someone'])->identityKey('app-key'));
        $this->assertNotSame($key, $this->make(['password' => 'other'])->identityKey('app-key'));
        $this->assertNotSame($key, $this->make(['user_type' => 'customer'])->identityKey('app-key'));
        $this->assertNotSame($key, $this->make()->identityKey('another-app-key'));
    }
}
