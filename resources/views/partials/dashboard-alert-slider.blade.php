@php
    $alerts = collect($alerts ?? [])->values();

    $typeConfig = [
        'info' => [
            'label' => 'Info',
            'icon' => 'fas fa-info-circle',
            'surface' => '#eaf4ff',
            'border' => '#1d6fd6',
            'title' => '#17365d',
            'text' => '#26415f',
            'meta' => '#58718f',
            'pill_bg' => '#d6eaff',
            'pill_text' => '#0f4f9c',
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'icon' => 'fas fa-tools',
            'surface' => '#fff3e6',
            'border' => '#f28c28',
            'title' => '#6d420b',
            'text' => '#84511a',
            'meta' => '#9b7346',
            'pill_bg' => '#ffe1c2',
            'pill_text' => '#9a5700',
        ],
        'warning' => [
            'label' => 'Warning',
            'icon' => 'fas fa-exclamation-triangle',
            'surface' => '#fff8d9',
            'border' => '#d8a707',
            'title' => '#614c03',
            'text' => '#725b08',
            'meta' => '#8d7927',
            'pill_bg' => '#ffefad',
            'pill_text' => '#856400',
        ],
        'danger' => [
            'label' => 'Danger',
            'icon' => 'fas fa-exclamation-circle',
            'surface' => '#ffebee',
            'border' => '#d64545',
            'title' => '#6e1e1e',
            'text' => '#7a2e2e',
            'meta' => '#946060',
            'pill_bg' => '#ffd1d7',
            'pill_text' => '#a12632',
        ],
    ];
@endphp

@if ($alerts->isNotEmpty())
    @once
        @push('styles')
            <style>
                .dashboard-alert-slider-wrap {
                    margin-bottom: 1rem;
                }

                .dashboard-alert-carousel {
                    border-radius: 12px;
                    overflow: hidden;
                }

                .dashboard-alert-slide {
                    border-radius: 12px;
                    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.08);
                    border-left: 5px solid var(--dashboard-alert-border, #1d6fd6);
                    background: var(--dashboard-alert-surface, #eaf4ff);
                    padding: 1rem 1.15rem;
                }

                .dashboard-alert-header {
                    display: flex;
                    align-items: flex-start;
                    justify-content: space-between;
                    gap: 1rem;
                    margin-bottom: 0.55rem;
                }

                .dashboard-alert-title-wrap {
                    min-width: 0;
                    flex: 1;
                }

                .dashboard-alert-pill {
                    display: inline-flex;
                    align-items: center;
                    gap: 0.35rem;
                    border-radius: 999px;
                    background: var(--dashboard-alert-pill-bg, #d6eaff);
                    color: var(--dashboard-alert-pill-text, #0f4f9c);
                    font-size: 0.73rem;
                    font-weight: 700;
                    letter-spacing: 0.01em;
                    padding: 0.28rem 0.62rem;
                    margin-bottom: 0.42rem;
                }

                .dashboard-alert-title {
                    color: var(--dashboard-alert-title, #17365d);
                    font-size: 1rem;
                    font-weight: 700;
                    line-height: 1.35;
                    margin: 0;
                }

                .dashboard-alert-message {
                    color: var(--dashboard-alert-text, #26415f);
                    font-size: 0.94rem;
                    line-height: 1.58;
                    margin-bottom: 0.75rem;
                    white-space: pre-line;
                }

                .dashboard-alert-period {
                    display: grid;
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                    gap: 0.75rem;
                }

                .dashboard-alert-period-block {
                    min-width: 0;
                }

                .dashboard-alert-period-label {
                    color: var(--dashboard-alert-meta, #58718f);
                    font-size: 0.75rem;
                    font-weight: 700;
                    letter-spacing: 0.01em;
                    margin-bottom: 0.2rem;
                }

                .dashboard-alert-period-value {
                    color: var(--dashboard-alert-meta, #58718f);
                    font-size: 0.82rem;
                    line-height: 1.4;
                    font-weight: 600;
                }

                .dashboard-alert-slider-wrap .carousel-indicators {
                    margin-bottom: 0.2rem;
                }

                .dashboard-alert-slider-wrap .carousel-indicators li {
                    width: 8px;
                    height: 8px;
                    border-radius: 999px;
                    border: 0;
                    background-color: rgba(23, 54, 93, 0.24);
                }

                .dashboard-alert-slider-wrap .carousel-indicators .active {
                    background-color: rgba(23, 54, 93, 0.58);
                }

                .dashboard-alert-slider-wrap .carousel-control-prev,
                .dashboard-alert-slider-wrap .carousel-control-next {
                    width: 3rem;
                    opacity: 1;
                }

                .dashboard-alert-slider-wrap .carousel-control-prev-icon,
                .dashboard-alert-slider-wrap .carousel-control-next-icon {
                    background-color: rgba(23, 54, 93, 0.48);
                    border-radius: 999px;
                    background-size: 54% 54%;
                    width: 2rem;
                    height: 2rem;
                }

                @media (max-width: 767.98px) {
                    .dashboard-alert-slide {
                        padding: 0.92rem 0.95rem;
                    }

                    .dashboard-alert-header {
                        flex-direction: column;
                        gap: 0.55rem;
                    }

                    .dashboard-alert-title {
                        font-size: 0.96rem;
                    }

                    .dashboard-alert-message {
                        font-size: 0.89rem;
                    }

                    .dashboard-alert-period {
                        grid-template-columns: 1fr;
                        gap: 0.5rem;
                    }
                }
            </style>
        @endpush
    @endonce

    <div class="dashboard-alert-slider-wrap">
        @if ($alerts->count() === 1)
            @php
                $alert = $alerts->first();
                $type = $alert->tipe ?? 'info';
                $config = $typeConfig[$type] ?? $typeConfig['info'];
            @endphp

            <div class="dashboard-alert-slide"
                style="
                    --dashboard-alert-surface: {{ $config['surface'] }};
                    --dashboard-alert-border: {{ $config['border'] }};
                    --dashboard-alert-title: {{ $config['title'] }};
                    --dashboard-alert-text: {{ $config['text'] }};
                    --dashboard-alert-meta: {{ $config['meta'] }};
                    --dashboard-alert-pill-bg: {{ $config['pill_bg'] }};
                    --dashboard-alert-pill-text: {{ $config['pill_text'] }};
                ">
                <div class="dashboard-alert-header">
                    <div class="dashboard-alert-title-wrap">
                        <div class="dashboard-alert-pill">
                            <i class="{{ $config['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $config['label'] }}</span>
                        </div>
                        <h6 class="dashboard-alert-title">{{ $alert->judul }}</h6>
                    </div>
                </div>

                <div class="dashboard-alert-message">{{ $alert->pesan }}</div>

                <div class="dashboard-alert-period">
                    <div class="dashboard-alert-period-block">
                        <div class="dashboard-alert-period-label">📅 Mulai Tayang</div>
                        <div class="dashboard-alert-period-value">
                            {{ optional($alert->start_at)->translatedFormat('d M Y H:i') ?? '-' }}
                        </div>
                    </div>
                    <div class="dashboard-alert-period-block">
                        <div class="dashboard-alert-period-label">⏰ Berakhir</div>
                        <div class="dashboard-alert-period-value">
                            {{ optional($alert->end_at)->translatedFormat('d M Y H:i') ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div id="dashboardAlertCarousel" class="carousel slide dashboard-alert-carousel" data-ride="carousel" data-interval="5000">
                <ol class="carousel-indicators">
                    @foreach ($alerts as $index => $alert)
                        <li data-target="#dashboardAlertCarousel" data-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}"></li>
                    @endforeach
                </ol>

                <div class="carousel-inner">
                    @foreach ($alerts as $index => $alert)
                        @php
                            $type = $alert->tipe ?? 'info';
                            $config = $typeConfig[$type] ?? $typeConfig['info'];
                        @endphp
                        <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                            <div class="dashboard-alert-slide"
                                style="
                                    --dashboard-alert-surface: {{ $config['surface'] }};
                                    --dashboard-alert-border: {{ $config['border'] }};
                                    --dashboard-alert-title: {{ $config['title'] }};
                                    --dashboard-alert-text: {{ $config['text'] }};
                                    --dashboard-alert-meta: {{ $config['meta'] }};
                                    --dashboard-alert-pill-bg: {{ $config['pill_bg'] }};
                                    --dashboard-alert-pill-text: {{ $config['pill_text'] }};
                                ">
                                <div class="dashboard-alert-header">
                                    <div class="dashboard-alert-title-wrap">
                                        <div class="dashboard-alert-pill">
                                            <i class="{{ $config['icon'] }}" aria-hidden="true"></i>
                                            <span>{{ $config['label'] }}</span>
                                        </div>
                                        <h6 class="dashboard-alert-title">{{ $alert->judul }}</h6>
                                    </div>
                                </div>

                                <div class="dashboard-alert-message">{{ $alert->pesan }}</div>

                                <div class="dashboard-alert-period">
                                    <div class="dashboard-alert-period-block">
                                        <div class="dashboard-alert-period-label">📅 Mulai Tayang</div>
                                        <div class="dashboard-alert-period-value">
                                            {{ optional($alert->start_at)->translatedFormat('d M Y H:i') ?? '-' }}
                                        </div>
                                    </div>
                                    <div class="dashboard-alert-period-block">
                                        <div class="dashboard-alert-period-label">⏰ Berakhir</div>
                                        <div class="dashboard-alert-period-value">
                                            {{ optional($alert->end_at)->translatedFormat('d M Y H:i') ?? '-' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <a class="carousel-control-prev" href="#dashboardAlertCarousel" role="button" data-slide="prev" aria-label="Sebelumnya">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </a>
                <a class="carousel-control-next" href="#dashboardAlertCarousel" role="button" data-slide="next" aria-label="Berikutnya">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </a>
            </div>
        @endif
    </div>
@endif
