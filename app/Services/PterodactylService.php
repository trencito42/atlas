<?php

namespace App\Services;

use GuzzleHttp\Client;

class PterodactylService
{
    protected Client $http;

    public function __construct()
    {
        $this->http = new Client([
            'timeout' => 10,
        ]);
    }

    protected function getHost(): ?string
    {
        // Prefer dynamic settings if present, fall back to config/services
        $host = function_exists('setting') ? (setting('pterodactyl_host') ?: null) : null;

        return $host ?: config('services.pterodactyl.host');
    }

    protected function getApplicationKey(): ?string
    {
        $key = function_exists('setting') ? (setting('pterodactyl_application_key') ?: null) : null;

        return $key ?: config('services.pterodactyl.application_key');
    }

    protected function getClientKey(): ?string
    {
        $key = function_exists('setting') ? (setting('pterodactyl_client_key') ?: null) : null;

        return $key ?: config('services.pterodactyl.client_key');
    }

    public function isConfigured(): bool
    {
        return (bool) ($this->getHost() && $this->getApplicationKey());
    }

    public function clientActionsAvailable(): bool
    {
        return (bool) ($this->getHost() && $this->getClientKey());
    }

    protected function requestApplication(string $method, string $path, array $options = []): array
    {
        $host = rtrim((string) $this->getHost(), '/');
        $key = $this->getApplicationKey();
        if (! $host || ! $key) {
            throw new \RuntimeException('Pterodactyl application API not configured');
        }
        $options['headers']['Authorization'] = 'Bearer '.$key;
        $options['headers']['Accept'] = 'application/json';
        $options['headers']['Content-Type'] = 'application/json';

        $res = $this->http->request($method, $host.'/api/application'.$path, $options);
        $body = (string) $res->getBody();

        return json_decode($body, true) ?: [];
    }

    protected function requestClient(string $method, string $path, array $options = []): array
    {
        $host = rtrim((string) $this->getHost(), '/');
        $key = $this->getClientKey();
        if (! $host || ! $key) {
            throw new \RuntimeException('Pterodactyl client API not configured');
        }
        $options['headers']['Authorization'] = 'Bearer '.$key;
        $options['headers']['Accept'] = 'application/json';
        $options['headers']['Content-Type'] = 'application/json';

        $res = $this->http->request($method, $host.'/api/client'.$path, $options);
        $body = (string) $res->getBody();

        return json_decode($body, true) ?: [];
    }

    /**
     * Attempts to find a panel server by matching allocation IP:Port
     * against the provided public IP and port.
     * Returns ['found' => bool, 'server' => array|null, 'allocation' => array|null]
     */
    public function findServerByAllocation(string $ip, int $port): array
    {
        $page = 1;
        $perPage = 50;
        while (true) {
            $data = $this->requestApplication('GET', '/servers', [
                'query' => [
                    'include' => 'allocations',
                    'page' => $page,
                    'per_page' => $perPage,
                ],
            ]);

            $items = $data['data'] ?? [];
            foreach ($items as $item) {
                $allocs = $item['relationships']['allocations']['data'] ?? [];
                foreach ($allocs as $a) {
                    $attr = $a['attributes'] ?? [];
                    $aIp = $attr['ip'] ?? ($attr['ip_alias'] ?? null);
                    $aPort = (int) ($attr['port'] ?? 0);
                    if (! $aIp) {
                        continue;
                    }
                    // Normalize potential alias like 0.0.0.0 or public ip
                    if ($aIp === $ip && $aPort === (int) $port) {
                        return [
                            'found' => true,
                            'server' => $item,
                            'allocation' => $attr,
                        ];
                    }
                }
            }

            $meta = $data['meta'] ?? [];
            $pagination = $meta['pagination'] ?? [];
            $current = (int) ($pagination['current_page'] ?? $page);
            $total = (int) ($pagination['total_pages'] ?? $page);
            if ($current >= $total) {
                break;
            }
            $page++;
        }

        return ['found' => false, 'server' => null, 'allocation' => null];
    }

    public function getClientIdentifierFromApplicationServer(array $applicationServer): array
    {
        $attr = $applicationServer['attributes'] ?? [];

        return [
            'uuid' => $attr['uuid'] ?? null,
            'identifier' => $attr['uuidShort'] ?? ($attr['identifier'] ?? ($attr['uuid'] ?? null)),
            'name' => $attr['name'] ?? null,
        ];
    }

    public function panelUrlForUuid(?string $uuid): ?string
    {
        if (! $uuid) {
            return null;
        }
        $host = rtrim((string) $this->getHost(), '/');

        return $host.'/server/'.$uuid;
    }

    public function getResources(string $identifier): array
    {
        return $this->requestClient('GET', '/servers/'.$identifier.'/resources');
    }

    public function powerAction(string $identifier, string $signal): array
    {
        $signal = strtolower($signal);
        if (! in_array($signal, ['start', 'stop', 'restart', 'kill'])) {
            throw new \InvalidArgumentException('Invalid power signal');
        }

        return $this->requestClient('POST', '/servers/'.$identifier.'/power', [
            'json' => ['signal' => $signal],
        ]);
    }

    public function sendCommand(string $identifier, string $command): array
    {
        return $this->requestClient('POST', '/servers/'.$identifier.'/command', [
            'json' => ['command' => $command],
        ]);
    }
}
