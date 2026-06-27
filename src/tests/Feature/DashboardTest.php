<?php

namespace Tests\Feature;

use App\Services\DockerTopologyService;
use Mockery;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_dashboard_renders_docker_snapshot(): void
    {
        $service = Mockery::mock(DockerTopologyService::class);
        $service->shouldReceive('snapshot')->once()->andReturn([
            'summary' => [
                'containers' => 1,
                'runningContainers' => 1,
                'stoppedContainers' => 0,
                'images' => 1,
                'volumes' => 1,
                'networks' => 1,
            ],
            'containers' => [[
                'id' => 'abc',
                'shortId' => 'abc',
                'name' => 'dockscope-app',
                'image' => 'dockscope-php:latest',
                'status' => 'Up 1 minute',
                'statusKey' => 'running',
                'ports' => ['8080:80/TCP'],
                'networks' => ['dockscope-net'],
                'volumes' => ['dockscope_src'],
                'relatedContainers' => [],
            ]],
            'images' => [['id' => 'img1', 'name' => 'dockscope-php:latest', 'size' => '123 MB']],
            'volumes' => [['name' => 'dockscope_src', 'driver' => 'local', 'mountpoint' => '/tmp/src']],
            'networks' => [['name' => 'dockscope-net', 'driver' => 'bridge', 'scope' => 'local', 'containerCount' => 1]],
            'dataSource' => ['mode' => 'live', 'label' => 'Docker Engine API'],
            'selected' => [
                'id' => 'abc',
                'shortId' => 'abc',
                'name' => 'dockscope-app',
                'image' => 'dockscope-php:latest',
                'status' => 'Up 1 minute',
                'statusKey' => 'running',
                'ports' => ['8080:80/TCP'],
                'networks' => ['dockscope-net'],
                'volumes' => ['dockscope_src'],
                'relatedContainers' => [],
            ],
        ]);

        $this->app->instance(DockerTopologyService::class, $service);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('DockScope')
            ->assertSee('dockscope-app')
            ->assertSee('Docker Engine API');
    }
}
