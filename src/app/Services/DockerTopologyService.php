<?php

namespace App\Services;

use Throwable;

class DockerTopologyService
{
    public function __construct(
        private readonly DockerEngineClient $client,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        try {
            if (! $this->client->isAvailable()) {
                return $this->sampleSnapshot('Docker socket not mounted');
            }

            $containers = $this->normalizeContainers($this->client->get('/v1.41/containers/json?all=1'));
            $images = $this->normalizeImages($this->client->get('/v1.41/images/json'));
            $volumes = $this->normalizeVolumes($this->client->get('/v1.41/volumes'));
            $networks = $this->normalizeNetworks($this->client->get('/v1.41/networks'));

            return $this->assembleSnapshot($containers, $images, $volumes, $networks, 'live', 'Docker Engine API');
        } catch (Throwable $exception) {
            return $this->sampleSnapshot($exception->getMessage());
        }
    }

    /**
     * @param array<int, array<string, mixed>> $containers
     * @param array<int, array<string, mixed>> $images
     * @param array<int, array<string, mixed>> $volumes
     * @param array<int, array<string, mixed>> $networks
     * @return array<string, mixed>
     */
    private function assembleSnapshot(array $containers, array $images, array $volumes, array $networks, string $sourceMode, string $sourceLabel): array
    {
        $summary = [
            'containers' => count($containers),
            'runningContainers' => count(array_filter($containers, fn (array $container): bool => $container['statusKey'] === 'running')),
            'stoppedContainers' => count(array_filter($containers, fn (array $container): bool => $container['statusKey'] !== 'running')),
            'images' => count($images),
            'volumes' => count($volumes),
            'networks' => count($networks),
        ];

        return [
            'summary' => $summary,
            'containers' => $containers,
            'images' => $images,
            'volumes' => $volumes,
            'networks' => $networks,
            'dataSource' => [
                'mode' => $sourceMode,
                'label' => $sourceLabel,
            ],
            'selected' => $containers[0] ?? null,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $containers
     * @return array<int, array<string, mixed>>
     */
    private function normalizeContainers(array $containers): array
    {
        $networkMembership = [];

        foreach ($containers as $container) {
            foreach (array_keys($container['NetworkSettings']['Networks'] ?? []) as $networkName) {
                $networkMembership[$networkName][] = ltrim((string) ($container['Names'][0] ?? 'container'), '/');
            }
        }

        return array_map(function (array $container) use ($networkMembership): array {
            $name = ltrim((string) ($container['Names'][0] ?? 'container'), '/');
            $networks = array_keys($container['NetworkSettings']['Networks'] ?? []);
            $volumes = array_values(array_filter(array_map(
                fn (array $mount): ?string => isset($mount['Name']) ? (string) $mount['Name'] : null,
                $container['Mounts'] ?? [],
            )));
            $ports = array_map(function (array $port): string {
                $privatePort = $port['PrivatePort'] ?? '-';
                $publicPort = $port['PublicPort'] ?? null;
                $type = strtoupper((string) ($port['Type'] ?? 'tcp'));

                return $publicPort ? "{$publicPort}:{$privatePort}/{$type}" : "{$privatePort}/{$type}";
            }, $container['Ports'] ?? []);

            $relatedContainers = collect($networks)
                ->flatMap(fn (string $network): array => $networkMembership[$network] ?? [])
                ->reject(fn (string $related): bool => $related === $name)
                ->unique()
                ->values()
                ->all();

            $state = (string) ($container['State'] ?? 'unknown');

            return [
                'id' => (string) ($container['Id'] ?? ''),
                'shortId' => substr((string) ($container['Id'] ?? ''), 0, 12),
                'name' => $name,
                'image' => (string) ($container['Image'] ?? 'unknown'),
                'status' => (string) ($container['Status'] ?? 'unknown'),
                'statusKey' => $state === 'running' ? 'running' : 'stopped',
                'ports' => $ports,
                'networks' => $networks,
                'volumes' => $volumes,
                'relatedContainers' => $relatedContainers,
            ];
        }, $containers);
    }

    /**
     * @param array<int, array<string, mixed>> $images
     * @return array<int, array<string, mixed>>
     */
    private function normalizeImages(array $images): array
    {
        return array_map(function (array $image): array {
            $tags = $image['RepoTags'] ?? ['<none>:<none>'];

            return [
                'id' => substr((string) ($image['Id'] ?? ''), 7, 12),
                'name' => (string) $tags[0],
                'size' => $this->formatBytes((int) ($image['Size'] ?? 0)),
            ];
        }, $images);
    }

    /**
     * @param array<string, mixed> $volumesResponse
     * @return array<int, array<string, mixed>>
     */
    private function normalizeVolumes(array $volumesResponse): array
    {
        return array_map(function (array $volume): array {
            return [
                'name' => (string) ($volume['Name'] ?? 'volume'),
                'driver' => (string) ($volume['Driver'] ?? 'local'),
                'mountpoint' => (string) ($volume['Mountpoint'] ?? ''),
            ];
        }, $volumesResponse['Volumes'] ?? []);
    }

    /**
     * @param array<int, array<string, mixed>> $networks
     * @return array<int, array<string, mixed>>
     */
    private function normalizeNetworks(array $networks): array
    {
        return array_map(function (array $network): array {
            return [
                'name' => (string) ($network['Name'] ?? 'network'),
                'driver' => (string) ($network['Driver'] ?? 'bridge'),
                'scope' => (string) ($network['Scope'] ?? 'local'),
                'containerCount' => count($network['Containers'] ?? []),
            ];
        }, $networks);
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleSnapshot(string $reason): array
    {
        $containers = [
            [
                'id' => 'sample-web-001',
                'shortId' => 'sample-web',
                'name' => 'dockscope-web',
                'image' => 'httpd:2.4',
                'status' => 'Up 12 minutes',
                'statusKey' => 'running',
                'ports' => ['8080:80/TCP'],
                'networks' => ['dockscope-net'],
                'volumes' => ['dockscope_src'],
                'relatedContainers' => ['dockscope-app', 'dockscope-db'],
            ],
            [
                'id' => 'sample-app-001',
                'shortId' => 'sample-app',
                'name' => 'dockscope-app',
                'image' => 'dockscope-php:latest',
                'status' => 'Up 12 minutes',
                'statusKey' => 'running',
                'ports' => [],
                'networks' => ['dockscope-net'],
                'volumes' => ['dockscope_src'],
                'relatedContainers' => ['dockscope-web', 'dockscope-db'],
            ],
            [
                'id' => 'sample-db-001',
                'shortId' => 'sample-db',
                'name' => 'dockscope-db',
                'image' => 'mysql:8.4',
                'status' => 'Exited (0) 2 hours ago',
                'statusKey' => 'stopped',
                'ports' => ['3306/TCP'],
                'networks' => ['dockscope-net'],
                'volumes' => ['dockscope_db_data'],
                'relatedContainers' => ['dockscope-web', 'dockscope-app'],
            ],
        ];

        $images = [
            ['id' => '8f1d0a32beef', 'name' => 'httpd:2.4', 'size' => '179 MB'],
            ['id' => '1a9c4a44cafe', 'name' => 'dockscope-php:latest', 'size' => '612 MB'],
            ['id' => '7bc21f10face', 'name' => 'mysql:8.4', 'size' => '603 MB'],
        ];

        $volumes = [
            ['name' => 'dockscope_src', 'driver' => 'local', 'mountpoint' => '/var/lib/docker/volumes/dockscope_src/_data'],
            ['name' => 'dockscope_db_data', 'driver' => 'local', 'mountpoint' => '/var/lib/docker/volumes/dockscope_db_data/_data'],
        ];

        $networks = [
            ['name' => 'dockscope-net', 'driver' => 'bridge', 'scope' => 'local', 'containerCount' => 3],
            ['name' => 'bridge', 'driver' => 'bridge', 'scope' => 'local', 'containerCount' => 0],
        ];

        $snapshot = $this->assembleSnapshot($containers, $images, $volumes, $networks, 'sample', 'Fallback sample');
        $snapshot['dataSource']['reason'] = $reason;

        return $snapshot;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $power), $power === 0 ? 0 : 1).' '.$units[$power];
    }
}
