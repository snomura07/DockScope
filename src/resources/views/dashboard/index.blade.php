@extends('layouts.app')

@section('content')
    @php
        $selected = $snapshot['selected'];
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
                    <h2 class="hero-title">Docker環境の接続関係をマップで確認</h2>
                    <p class="hero-copy">コンテナ、ネットワーク、ボリューム、公開ポートをひとつの視点に集約しています。</p>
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
                        <div class="panel-title">Infrastructure Map</div>
                        <div class="panel-subtitle">クリックすると右側の詳細パネルが切り替わります。</div>
                    </div>
                </div>

                <div class="map-grid">
                    @foreach ($snapshot['containers'] as $container)
                        <button
                            class="node-card {{ $container['statusKey'] === 'running' ? 'is-running' : 'is-stopped' }} {{ $loop->first ? 'is-selected' : '' }}"
                            type="button"
                            data-node-card
                            data-node='@json($container)'
                        >
                            <div class="node-status">
                                <span class="status-dot"></span>
                                <span>{{ $container['status'] }}</span>
                            </div>
                            <h3>{{ $container['name'] }}</h3>
                            <div class="node-meta">
                                <span><i class="bi bi-box"></i> {{ $container['image'] }}</span>
                                <span><i class="bi bi-ethernet"></i> {{ implode(', ', $container['networks']) ?: 'なし' }}</span>
                                <span><i class="bi bi-usb-plug"></i> {{ implode(', ', $container['ports']) ?: '未公開' }}</span>
                            </div>
                        </button>
                    @endforeach
                </div>

                <div class="link-cloud">
                    @foreach ($snapshot['networks'] as $network)
                        <div class="link-pill">
                            <i class="bi bi-diagram-2"></i>
                            <span>{{ $network['name'] }}</span>
                            <small>{{ $network['containerCount'] }} containers</small>
                        </div>
                    @endforeach
                </div>
            </section>
        </main>

        <aside class="detail-panel" id="detail-panel">
            <div class="panel-title">詳細パネル</div>
            @if ($selected)
                <div class="detail-header">
                    <div class="detail-name" data-detail="name">{{ $selected['name'] }}</div>
                    <div class="detail-status {{ $selected['statusKey'] === 'running' ? 'is-running' : 'is-stopped' }}" data-detail-status>
                        {{ $selected['status'] }}
                    </div>
                </div>

                <dl class="detail-list">
                    <div>
                        <dt>コンテナ ID</dt>
                        <dd data-detail="shortId">{{ $selected['shortId'] }}</dd>
                    </div>
                    <div>
                        <dt>使用イメージ</dt>
                        <dd data-detail="image">{{ $selected['image'] }}</dd>
                    </div>
                    <div>
                        <dt>公開ポート</dt>
                        <dd data-detail="ports">{{ implode(', ', $selected['ports']) ?: '未公開' }}</dd>
                    </div>
                    <div>
                        <dt>接続ネットワーク</dt>
                        <dd data-detail="networks">{{ implode(', ', $selected['networks']) ?: 'なし' }}</dd>
                    </div>
                    <div>
                        <dt>使用ボリューム</dt>
                        <dd data-detail="volumes">{{ implode(', ', $selected['volumes']) ?: 'なし' }}</dd>
                    </div>
                    <div>
                        <dt>関連コンテナ</dt>
                        <dd data-detail="relatedContainers">{{ implode(', ', $selected['relatedContainers']) ?: 'なし' }}</dd>
                    </div>
                </dl>
            @endif

            <section class="inventory-panel">
                <div class="panel-title mini">Images</div>
                <ul class="inventory-list">
                    @foreach ($snapshot['images'] as $image)
                        <li>
                            <span>{{ $image['name'] }}</span>
                            <small>{{ $image['size'] }}</small>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="inventory-panel">
                <div class="panel-title mini">Volumes</div>
                <ul class="inventory-list">
                    @foreach ($snapshot['volumes'] as $volume)
                        <li>
                            <span>{{ $volume['name'] }}</span>
                            <small>{{ $volume['driver'] }}</small>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
@endsection
