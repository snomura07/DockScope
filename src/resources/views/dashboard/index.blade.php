@extends('layouts.app')

@section('content')
    @php
        $selected = $snapshot['selected'];
        $stageWidth = 1680;

        $networkToContainers = [];
        $volumeToContainers = [];

        foreach ($snapshot['containers'] as $container) {
            foreach ($container['networks'] as $networkName) {
                $networkToContainers[$networkName][] = $container['name'];
            }

            foreach ($container['volumes'] as $volumeName) {
                $volumeToContainers[$volumeName][] = $container['name'];
            }
        }

        $buildDetail = function (array $entity, string $kind): array {
            return match ($kind) {
                'network' => [
                    'kind' => 'network',
                    'tone' => 'network',
                    'title' => $entity['name'],
                    'badge' => strtoupper($entity['scope']),
                    'summary' => $entity['driver'].' network',
                    'fields' => [
                        ['label' => '接続コンテナ数', 'value' => (string) $entity['containerCount']],
                        ['label' => 'ドライバ', 'value' => $entity['driver']],
                        ['label' => 'スコープ', 'value' => $entity['scope']],
                    ],
                ],
                'volume' => [
                    'kind' => 'volume',
                    'tone' => 'volume',
                    'title' => $entity['name'],
                    'badge' => strtoupper($entity['driver']),
                    'summary' => 'Persistent volume',
                    'fields' => [
                        ['label' => 'ドライバ', 'value' => $entity['driver']],
                        ['label' => 'マウントポイント', 'value' => $entity['mountpoint'] ?: 'なし'],
                    ],
                ],
                'image' => [
                    'kind' => 'image',
                    'tone' => 'image',
                    'title' => $entity['name'],
                    'badge' => $entity['size'],
                    'summary' => 'Container image',
                    'fields' => [
                        ['label' => 'イメージ ID', 'value' => $entity['id']],
                        ['label' => 'サイズ', 'value' => $entity['size']],
                    ],
                ],
                default => [
                    'kind' => 'container',
                    'tone' => $entity['statusKey'] === 'running' ? 'running' : 'stopped',
                    'title' => $entity['name'],
                    'badge' => $entity['status'],
                    'summary' => $entity['image'],
                    'fields' => [
                        ['label' => 'コンテナ ID', 'value' => $entity['shortId']],
                        ['label' => '使用イメージ', 'value' => $entity['image']],
                        ['label' => '公開ポート', 'value' => implode(', ', $entity['ports']) ?: '未公開'],
                        ['label' => '接続ネットワーク', 'value' => implode(', ', $entity['networks']) ?: 'なし'],
                        ['label' => '使用ボリューム', 'value' => implode(', ', $entity['volumes']) ?: 'なし'],
                        ['label' => '関連コンテナ', 'value' => implode(', ', $entity['relatedContainers']) ?: 'なし'],
                    ],
                ],
            };
        };

        $containers = $snapshot['containers'];
        usort($containers, function (array $left, array $right) use ($networkToContainers): int {
            $leftPrimary = $left['networks'][0] ?? 'zzz';
            $rightPrimary = $right['networks'][0] ?? 'zzz';
            $leftWeight = count($networkToContainers[$leftPrimary] ?? []);
            $rightWeight = count($networkToContainers[$rightPrimary] ?? []);

            return [$leftPrimary, -$leftWeight, $left['statusKey'] !== 'running', $left['name']]
                <=>
                [$rightPrimary, -$rightWeight, $right['statusKey'] !== 'running', $right['name']];
        });

        $containerPositions = [];
        foreach ($containers as $index => $container) {
            $containerPositions[$container['name']] = [
                'x' => 610 + (($index % 2) * 46),
                'y' => 190 + ($index * 186),
            ];
        }

        $containerHeight = max(count($containers), 1);

        $networks = array_values(array_filter(
            $snapshot['networks'],
            fn (array $network): bool => count($networkToContainers[$network['name']] ?? []) > 0,
        ));
        usort($networks, function (array $left, array $right) use ($networkToContainers, $containerPositions): int {
            $leftNames = $networkToContainers[$left['name']] ?? [];
            $rightNames = $networkToContainers[$right['name']] ?? [];
            $leftAverage = count($leftNames) > 0
                ? array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $leftNames)) / count($leftNames)
                : PHP_INT_MAX;
            $rightAverage = count($rightNames) > 0
                ? array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $rightNames)) / count($rightNames)
                : PHP_INT_MAX;

            return [$leftAverage, $left['name']] <=> [$rightAverage, $right['name']];
        });

        $networkPositions = [];
        $previousNetworkY = 170;
        foreach ($networks as $index => $network) {
            $containerNames = $networkToContainers[$network['name']] ?? [];
            $desiredY = count($containerNames) > 0
                ? (int) round(array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $containerNames)) / count($containerNames))
                : 190 + ($index * 130);
            $actualY = max($desiredY, $previousNetworkY + 112);
            $networkPositions[$network['name']] = [
                'x' => 70,
                'y' => $actualY,
            ];
            $previousNetworkY = $actualY;
        }

        $volumes = array_values(array_filter(
            $snapshot['volumes'],
            fn (array $volume): bool => count($volumeToContainers[$volume['name']] ?? []) > 0,
        ));
        usort($volumes, function (array $left, array $right) use ($volumeToContainers, $containerPositions): int {
            $leftNames = $volumeToContainers[$left['name']] ?? [];
            $rightNames = $volumeToContainers[$right['name']] ?? [];
            $leftAverage = count($leftNames) > 0
                ? array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $leftNames)) / count($leftNames)
                : PHP_INT_MAX;
            $rightAverage = count($rightNames) > 0
                ? array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $rightNames)) / count($rightNames)
                : PHP_INT_MAX;

            return [$leftAverage, $left['name']] <=> [$rightAverage, $right['name']];
        });

        $volumePositions = [];
        $previousVolumeY = 170;
        foreach ($volumes as $index => $volume) {
            $containerNames = $volumeToContainers[$volume['name']] ?? [];
            $desiredY = count($containerNames) > 0
                ? (int) round(array_sum(array_map(fn (string $name): int => $containerPositions[$name]['y'], $containerNames)) / count($containerNames))
                : 190 + ($index * 130);
            $actualY = max($desiredY, $previousVolumeY + 112);
            $volumePositions[$volume['name']] = [
                'x' => 1420,
                'y' => $actualY,
            ];
            $previousVolumeY = $actualY;
        }

        $stageHeight = max(
            1060,
            380 + ($containerHeight * 194),
            320 + (count($networks) * 130),
            320 + (count($volumes) * 130),
        );

        $selectedDetail = $selected ? $buildDetail($selected, 'container') : null;
    @endphp
    <div class="dockscope-shell">
        <aside class="sidebar-panel">
            <div>
                <div class="eyebrow">Docker Visual Map</div>
                <h1 class="brand-title">DockScope</h1>
                <p class="brand-copy">ローカルDocker環境を、一覧ではなく接続構造として俯瞰するためのダッシュボードです。</p>
            </div>

            <nav class="nav-stack">
                <a class="nav-item active" href="#"><i class="bi bi-diagram-3"></i><span>インフラマップ</span></a>
                <a class="nav-item" href="#"><i class="bi bi-box-seam"></i><span>コンテナ</span></a>
                <a class="nav-item" href="#"><i class="bi bi-layers"></i><span>イメージ</span></a>
                <a class="nav-item" href="#"><i class="bi bi-hdd-stack"></i><span>ボリューム</span></a>
                <a class="nav-item" href="#"><i class="bi bi-diagram-2"></i><span>ネットワーク</span></a>
                <a class="nav-item" href="#"><i class="bi bi-sliders"></i><span>設定</span></a>
            </nav>

            <section class="summary-panel">
                <div class="panel-title">環境サマリー</div>
                <div class="metric-grid">
                    <div class="metric-card">
                        <span>コンテナ</span>
                        <strong>{{ $snapshot['summary']['containers'] }}</strong>
                    </div>
                    <div class="metric-card is-live">
                        <span>起動中</span>
                        <strong>{{ $snapshot['summary']['runningContainers'] }}</strong>
                    </div>
                    <div class="metric-card">
                        <span>停止中</span>
                        <strong>{{ $snapshot['summary']['stoppedContainers'] }}</strong>
                    </div>
                    <div class="metric-card">
                        <span>イメージ</span>
                        <strong>{{ $snapshot['summary']['images'] }}</strong>
                    </div>
                    <div class="metric-card">
                        <span>ボリューム</span>
                        <strong>{{ $snapshot['summary']['volumes'] }}</strong>
                    </div>
                    <div class="metric-card">
                        <span>ネットワーク</span>
                        <strong>{{ $snapshot['summary']['networks'] }}</strong>
                    </div>
                </div>
            </section>
        </aside>

        <main class="content-panel">
            <section class="hero-panel">
                <div>
                    <div class="eyebrow">Live Overview</div>
                    <h2 class="hero-title">Docker環境をワークスペース上のオブジェクトとして把握</h2>
                    <p class="hero-copy">カード一覧ではなく、コンテナを主役にした広い空間でネットワークやボリュームとの関係を追えるようにしています。</p>
                </div>
                <div class="source-badge {{ $snapshot['dataSource']['mode'] === 'live' ? 'is-live' : 'is-sample' }}">
                    <span>{{ $snapshot['dataSource']['label'] }}</span>
                    @if (($snapshot['dataSource']['reason'] ?? null))
                        <small>{{ $snapshot['dataSource']['reason'] }}</small>
                    @endif
                </div>
            </section>

            <section class="map-panel">
                <div class="panel-title-row">
                    <div>
                        <div class="panel-title">Spatial Infrastructure Map</div>
                        <div class="panel-subtitle">ドラッグで移動、ズームで拡大。オブジェクトを選ぶと右側の詳細が切り替わります。</div>
                    </div>
                    <div class="workspace-legend">
                        <span><i class="bi bi-box-seam"></i> Container object</span>
                        <span><i class="bi bi-diagram-2"></i> Network lane</span>
                        <span><i class="bi bi-hdd-stack"></i> Volume dock</span>
                    </div>
                </div>

                <div class="workspace-toolbar">
                    <div class="toolbar-badge">Containers {{ $snapshot['summary']['containers'] }}</div>
                    <div class="toolbar-badge">Images {{ $snapshot['summary']['images'] }}</div>
                    <div class="toolbar-badge">Networks {{ count($networks) }}</div>
                    <div class="toolbar-spacer"></div>
                    <button class="toolbar-button" type="button" data-zoom-out>-</button>
                    <button class="toolbar-button" type="button" data-zoom-reset>100%</button>
                    <button class="toolbar-button" type="button" data-zoom-in>+</button>
                </div>

                <div class="workspace-frame">
                    <div class="workspace-hint">Drag space</div>
                    <div class="workspace-viewport" data-workspace-viewport>
                        <div
                            class="workspace-stage"
                            data-workspace-stage
                            style="--stage-width: {{ $stageWidth }}px; --stage-height: {{ $stageHeight }}px;"
                        >
                            <div class="workspace-lane is-network"></div>
                            <div class="workspace-lane is-container"></div>
                            <div class="workspace-lane is-volume"></div>

                            <div class="lane-header is-network">
                                <div class="lane-header-title"><i class="bi bi-diagram-2"></i> Network Zone</div>
                                <p>接続レーン。ここから各コンテナへ線が伸びます。</p>
                            </div>

                            <div class="lane-header is-container">
                                <div class="lane-header-title"><i class="bi bi-box-seam"></i> Container Workspace</div>
                                <p>実体のあるコンテナオブジェクトを配置する中心エリアです。</p>
                            </div>

                            <div class="lane-header is-volume">
                                <div class="lane-header-title"><i class="bi bi-hdd-stack"></i> Volume Dock</div>
                                <p>永続化先。右側に分離して配置します。</p>
                            </div>

                            <svg
                                class="workspace-links"
                                viewBox="0 0 {{ $stageWidth }} {{ $stageHeight }}"
                                preserveAspectRatio="none"
                                aria-hidden="true"
                            >
                                @foreach ($containers as $container)
                                    @php
                                        $containerPoint = $containerPositions[$container['name']];
                                    @endphp
                                    @foreach ($container['networks'] as $networkName)
                                        @if (isset($networkPositions[$networkName]))
                                            @php
                                                $networkPoint = $networkPositions[$networkName];
                                                $controlLeftX = 320;
                                                $controlRightX = $containerPoint['x'] - 90;
                                            @endphp
                                            <path
                                                d="M {{ $networkPoint['x'] + 184 }} {{ $networkPoint['y'] + 48 }} C {{ $controlLeftX }} {{ $networkPoint['y'] + 48 }}, {{ $controlRightX }} {{ $containerPoint['y'] + 94 }}, {{ $containerPoint['x'] + 18 }} {{ $containerPoint['y'] + 94 }}"
                                            />
                                        @endif
                                    @endforeach
                                    @foreach ($container['volumes'] as $volumeName)
                                        @if (isset($volumePositions[$volumeName]))
                                            @php
                                                $volumePoint = $volumePositions[$volumeName];
                                                $controlLeftX = $containerPoint['x'] + 380;
                                                $controlRightX = $volumePoint['x'] - 90;
                                            @endphp
                                            <path
                                                class="is-volume-link"
                                                d="M {{ $containerPoint['x'] + 292 }} {{ $containerPoint['y'] + 124 }} C {{ $controlLeftX }} {{ $containerPoint['y'] + 124 }}, {{ $controlRightX }} {{ $volumePoint['y'] + 50 }}, {{ $volumePoint['x'] }} {{ $volumePoint['y'] + 50 }}"
                                            />
                                        @endif
                                    @endforeach
                                @endforeach
                            </svg>

                            @foreach ($networks as $network)
                                @php
                                    $position = $networkPositions[$network['name']];
                                @endphp
                                <button
                                    class="space-node network-node"
                                    type="button"
                                    data-node-card
                                    data-node='@json($buildDetail($network, "network"))'
                                    style="--x: {{ $position['x'] }}px; --y: {{ $position['y'] }}px;"
                                >
                                    <span class="space-node-icon"><i class="bi bi-diagram-2"></i></span>
                                    <div class="space-node-copy">
                                        <strong>{{ $network['name'] }}</strong>
                                        <small>{{ $network['containerCount'] }} containers</small>
                                    </div>
                                </button>
                            @endforeach

                            @foreach ($containers as $container)
                                @php
                                    $position = $containerPositions[$container['name']];
                                @endphp
                                <button
                                    class="space-node container-node {{ $container['statusKey'] === 'running' ? 'is-running' : 'is-stopped' }} {{ $loop->first ? 'is-selected' : '' }}"
                                    type="button"
                                    data-node-card
                                    data-node='@json($buildDetail($container, "container"))'
                                    style="--x: {{ $position['x'] }}px; --y: {{ $position['y'] }}px;"
                                >
                                    <div class="container-node-head">
                                        <div class="container-kind">Container object</div>
                                        <div class="container-health">
                                            <span class="status-dot"></span>
                                            <span>{{ $container['statusKey'] }}</span>
                                        </div>
                                    </div>
                                    <div class="container-node-body">
                                        <h3>{{ $container['name'] }}</h3>
                                        <p>{{ $container['image'] }}</p>
                                    </div>
                                    <div class="container-node-foot">
                                        <span><i class="bi bi-ethernet"></i> {{ count($container['networks']) }} networks</span>
                                        <span><i class="bi bi-usb-plug"></i> {{ count($container['ports']) }} ports</span>
                                        <span><i class="bi bi-hdd-stack"></i> {{ count($container['volumes']) }} volumes</span>
                                    </div>
                                </button>
                            @endforeach

                            @foreach ($volumes as $volume)
                                @php
                                    $position = $volumePositions[$volume['name']];
                                @endphp
                                <button
                                    class="space-node volume-node"
                                    type="button"
                                    data-node-card
                                    data-node='@json($buildDetail($volume, "volume"))'
                                    style="--x: {{ $position['x'] }}px; --y: {{ $position['y'] }}px;"
                                >
                                    <span class="space-node-icon"><i class="bi bi-hdd-stack"></i></span>
                                    <div class="space-node-copy">
                                        <strong>{{ $volume['name'] }}</strong>
                                        <small>{{ $volume['driver'] }}</small>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <aside class="detail-panel" id="detail-panel">
            <div class="panel-title">Object Inspector</div>
            @if ($selectedDetail)
                <div class="detail-header">
                    <div class="detail-kind" data-detail-kind>{{ strtoupper($selectedDetail['kind']) }}</div>
                    <div class="detail-name" data-detail-title>{{ $selectedDetail['title'] }}</div>
                    <div class="detail-status is-{{ $selectedDetail['tone'] }}" data-detail-badge>
                        {{ $selectedDetail['badge'] }}
                    </div>
                    <p class="detail-summary" data-detail-summary>{{ $selectedDetail['summary'] }}</p>
                </div>

                <dl class="detail-list" data-detail-fields>
                    @foreach ($selectedDetail['fields'] as $field)
                        <div>
                            <dt>{{ $field['label'] }}</dt>
                            <dd>{{ $field['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            <section class="inventory-panel">
                <div class="panel-title mini">Image Shelf</div>
                <ul class="inventory-list">
                    @foreach ($snapshot['images'] as $image)
                        <li data-node-card data-node='@json($buildDetail($image, "image"))'>
                            <span>{{ $image['name'] }}</span>
                            <small>{{ $image['size'] }}</small>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="inventory-panel">
                <div class="panel-title mini">Volume Dock</div>
                <ul class="inventory-list">
                    @foreach ($snapshot['volumes'] as $volume)
                        <li data-node-card data-node='@json($buildDetail($volume, "volume"))'>
                            <span>{{ $volume['name'] }}</span>
                            <small>{{ $volume['driver'] }}</small>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
@endsection
