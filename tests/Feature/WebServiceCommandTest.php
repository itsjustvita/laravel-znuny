<?php

namespace ItsJustVita\LaravelZnuny\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use ItsJustVita\LaravelZnuny\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Yaml\Yaml as SymfonyYaml;

final class WebServiceCommandTest extends TestCase
{
    /**
     * @param  array<string, mixed>  $definition
     * @return array<string, string> operation => route
     */
    private function routes(array $definition): array
    {
        return array_map(fn (array $route): string => $route['Route'], $definition['Provider']['Transport']['Config']['RouteOperationMapping']);
    }

    public function test_it_prints_the_web_service_of_the_default_connection(): void
    {
        $this->assertSame(0, Artisan::call('znuny:webservice'));
        $output = Artisan::output();

        // The test connection uses the operation-name routes.
        $this->assertSame('/TicketSearch', $this->routes(SymfonyYaml::parse($output))['TicketSearch']);
        $this->assertStringNotContainsString('Left out', $output);
    }

    public function test_operations_znuny_does_not_ship_are_left_out_and_named(): void
    {
        config(['znuny.connections.default.routes' => ['extends' => 'operation-name', 'QueueGet' => 'POST /QueueGet/:QueueID']]);

        $this->assertSame(0, Artisan::call('znuny:webservice'));
        $output = Artisan::output();

        $this->assertArrayNotHasKey('QueueGet', $this->routes(SymfonyYaml::parse($output)));
        $this->assertMatchesRegularExpression('/^# Left out.*QueueGet/m', $output);
    }

    public function test_routes_can_be_given_without_a_connection(): void
    {
        config(['znuny.connections' => []]);

        $this->assertSame(0, Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector']));
        $this->assertSame('/Ticket/Search', $this->routes(SymfonyYaml::parse(Artisan::output()))['TicketSearch']);
    }

    public function test_also_adds_the_operations_znuny_ships_in_other_web_services(): void
    {
        $this->assertSame(0, Artisan::call('znuny:webservice', [
            '--routes' => 'generic-ticket-connector',
            '--also' => ['TimeAccountingGet', 'OutOfOffice'],
        ]));

        $definition = SymfonyYaml::parse(Artisan::output());

        $this->assertSame('/TimeAccountingGet', $this->routes($definition)['TimeAccountingGet']);
        $this->assertSame('/OutOfOffice', $this->routes($definition)['OutOfOffice']);
        $this->assertSame('User::OutOfOffice', $definition['Provider']['Operation']['OutOfOffice']['Type']);
        $this->assertSame('/Session', $this->routes($definition)['SessionCreate']);
    }

    public function test_also_refuses_operations_znuny_does_not_ship(): void
    {
        $this->assertSame(1, Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--also' => ['QueueList']]));
        $this->assertStringContainsString('TimeAccountingGet, OutOfOffice', Artisan::output());
    }

    public function test_an_unknown_connection_without_routes_fails(): void
    {
        $this->assertSame(1, Artisan::call('znuny:webservice', ['connection' => 'nope']));
        $this->assertStringContainsString('--routes', Artisan::output());
    }

    public function test_it_writes_a_file_and_explains_the_import(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'znuny-webservice-');

        try {
            $this->assertSame(0, Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--output' => $file]));

            $this->assertSame('/Ticket/Search', $this->routes(SymfonyYaml::parseFile($file))['TicketSearch']);
            $output = Artisan::output();

            // Znuny's console is bin/znuny.Console.pl from 7.5 and bin/otrs.Console.pl before.
            $this->assertStringContainsString('bin/znuny.Console.pl Admin::WebService::Add', $output);
            $this->assertStringContainsString('bin/otrs.Console.pl before Znuny 7.5', $output);
        } finally {
            @unlink($file);
        }
    }

    public function test_webhooks_use_the_app_url_and_the_webhook_config(): void
    {
        config(['app.url' => 'https://app.example.com', 'znuny.webhooks.auth.token' => 'secret']);

        Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate, ArticleCreate', '--with-token' => true]);
        $config = SymfonyYaml::parse(Artisan::output())['Requester']['Transport']['Config'];

        $this->assertSame('https://app.example.com', $config['Host']);
        $this->assertSame(['X-Znuny-Token' => 'secret'], $config['AdditionalHeaders']);

        Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate']);
        $output = Artisan::output();

        $this->assertSame(['X-Znuny-Token' => 'CHANGE-ME'], SymfonyYaml::parse($output)['Requester']['Transport']['Config']['AdditionalHeaders']);
        $this->assertMatchesRegularExpression('/^# .*CHANGE-ME/m', $output);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function webhookUrls(): array
    {
        return [
            'localhost' => ['http://localhost', true],
            'localhost with a port' => ['http://localhost:8000/', true],
            'a .localhost name' => ['http://app.localhost', true],
            'IPv4 loopback' => ['http://127.0.0.1:8000', true],
            'IPv6 loopback' => ['http://[::1]:8000', true],
            'all interfaces' => ['http://0.0.0.0', true],
            'a public name' => ['https://app.example.com', false],
            'a name that starts with 127' => ['https://127.example.com', false],
            'the Docker host' => ['http://host.docker.internal:8099', false],
        ];
    }

    #[DataProvider('webhookUrls')]
    public function test_a_webhook_host_on_znunys_own_machine_is_flagged(string $url, bool $flagged): void
    {
        Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate', '--webhook-url' => $url]);

        $this->assertSame($flagged, preg_match('/^# The webhook host .* points to the machine Znuny runs on\..*--webhook-url/m', Artisan::output()) === 1);
    }

    public function test_the_file_summary_names_the_webhook_url(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'znuny-webservice-');

        try {
            Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate', '--webhook-url' => 'https://app.example.com/', '--output' => $file]);

            $this->assertStringContainsString('Znuny will send webhooks to [https://app.example.com/znuny/webhooks].', Artisan::output());
        } finally {
            @unlink($file);
        }
    }

    public function test_webhooks_need_a_url(): void
    {
        config(['app.url' => null]);

        $this->assertSame(1, Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate']));
        $this->assertStringContainsString('--webhook-url', Artisan::output());
    }

    public function test_a_value_that_is_not_valid_utf8_fails_with_its_name(): void
    {
        config(['app.url' => 'https://app.example.com', 'znuny.webhooks.auth.token' => "secret\xE4"]);

        $this->assertSame(1, Artisan::call('znuny:webservice', ['--routes' => 'generic-ticket-connector', '--webhooks' => 'TicketCreate', '--with-token' => true]));
        $this->assertStringContainsString('[Requester.Transport.Config.AdditionalHeaders.X-Znuny-Token]', Artisan::output());
    }
}
