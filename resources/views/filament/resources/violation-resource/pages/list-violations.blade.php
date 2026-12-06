<x-filament-panels::page>
    <style>
        .vio-v-tabs { display:inline-flex; gap:4px; padding:4px; border-radius:12px; background:#f1f5f9; border:1px solid #e2e8f0; margin-bottom:1rem; }
        .vio-v-tab { border:0; background:transparent; cursor:pointer; border-radius:9px; padding:8px 14px; font-size:13px; font-weight:650; color:#64748b; }
        .vio-v-tab.is-active { background:#fff; color:#0f172a; box-shadow:0 1px 2px rgba(15,23,42,.06), 0 0 0 1px rgba(226,232,240,.9); }
        .vio-acc-day { border-radius:16px; background:#fff; border:1px solid #cbd5e1; box-shadow:0 10px 28px rgba(34,58,78,.07); overflow:hidden; }
        .vio-acc-day + .vio-acc-day { margin-top:14px; }
        .vio-acc-day > .vio-acc-head { width:100%; display:flex; align-items:center; gap:10px; text-align:left; padding:12px 14px 12px 10px; background:#f8fafc; border:0; }
        .vio-acc-day > .vio-acc-head:hover { background:#e8eef5; }
        .vio-acc-day-body { padding:10px 12px 12px; background:#f8fafc; border-top:1px solid #e2e8f0; }
        .vio-acc { border-radius:14px; background:#fff; border:1px solid #e2e8f0; box-shadow:0 4px 14px rgba(34,58,78,.04); overflow:hidden; }
        .vio-acc + .vio-acc { margin-top:8px; }
        .vio-acc-head { width:100%; display:flex; align-items:center; gap:10px; text-align:left; padding:10px 12px 10px 8px; background:#f8fafc; border:0; }
        .vio-acc-head:hover { background:#f1f5f9; }
        .vio-acc-toggle { flex:1; min-width:0; display:flex; align-items:center; gap:12px; text-align:left; border:0; background:transparent; cursor:pointer; padding:4px 6px; border-radius:8px; color:inherit; }
        .vio-acc-toggle:hover { background:rgba(15,23,42,.04); }
        .vio-acc-update-btn { flex-shrink:0; display:inline-flex; align-items:center; gap:4px; border-radius:8px; padding:6px 10px; font-size:11px; font-weight:700; color:#92400e; background:#fef3c7; border:1px solid #fbbf24; cursor:pointer; white-space:nowrap; transition:background .15s ease, box-shadow .15s ease, transform .1s ease; }
        .vio-acc-update-btn:hover { background:#fde68a; }
        .vio-acc-update-btn:disabled,
        .vio-acc-update-btn.is-updating { opacity:1; cursor:wait; background:#fbbf24; color:#78350f; box-shadow:0 0 0 3px rgba(251,191,36,.35); }
        .vio-acc-update-btn .vio-acc-update-spin { width:12px; height:12px; border:2px solid rgba(120,53,15,.25); border-top-color:#78350f; border-radius:999px; animation:vio-acc-spin .7s linear infinite; }
        @keyframes vio-acc-spin { to { transform:rotate(360deg); } }
        .vio-acc-update-banner {
            align-items:center; gap:10px; margin:0 0 12px; padding:10px 14px;
            border-radius:12px; background:#fffbeb; border:1px solid #fbbf24; color:#92400e;
            font-size:13px; font-weight:700;
        }
        .vio-acc-chevron { width:1.1rem; height:1.1rem; color:#64748b; flex-shrink:0; transition:transform .15s ease; }
        .vio-acc-open .vio-acc-chevron, .vio-acc-day.vio-acc-open > .vio-acc-head .vio-acc-chevron { transform:rotate(90deg); }
        .vio-acc-title { font-size:13px; font-weight:700; color:#0f172a; }
        .vio-acc-day .vio-acc-title { font-size:15px; font-weight:800; }
        .vio-acc-sub { font-size:11px; color:#64748b; margin-top:2px; }
        .vio-acc-count { flex-shrink:0; font-size:11px; font-weight:700; color:#475569; background:#e2e8f0; border-radius:999px; padding:2px 9px; }
        .vio-acc-imported-when { flex-shrink:0; font-size:12px; font-weight:800; color:#047857; font-variant-numeric:tabular-nums; white-space:nowrap; }
        .vio-acc-status { flex-shrink:0; font-size:11px; font-weight:700; border-radius:999px; padding:2px 9px; background:#ecfdf5; color:#047857; border:1px solid #86efac; }
        .vio-acc-body { border-top:1px solid #e2e8f0; }
        .vio-fines-table { border-collapse:separate; border-spacing:0; }
        .vio-fines-table thead th { position:sticky; top:0; z-index:1; background:#f8fafc; font-size:11px; letter-spacing:.04em; font-weight:600; color:#64748b; border-bottom:1px solid #e2e8f0; padding:10px 12px; white-space:nowrap; }
        .vio-fines-table tbody td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; font-size:13px; color:#0f172a; }
        .vio-fines-table tbody tr:hover td { background:#f8fafc; }
        .vio-chip { display:inline-flex; align-items:center; border-radius:999px; padding:2px 8px; font-size:11px; font-weight:600; line-height:1.35; white-space:nowrap; }
        .vio-chip-ok { background:#ecfdf5; color:#047857; }
        .vio-chip-slate { background:#f1f5f9; color:#64748b; border:1px solid #cbd5e1; }
        .vio-chip-warn { background:#fffbeb; color:#b45309; border:1px solid #fbbf24; }
        .vio-chip-sky { background:#f0f9ff; color:#0369a1; }
        .vio-chip-critical {
            background:#fef2f2; color:#b91c1c; border:1px solid #f87171;
            font-weight:800; letter-spacing:.01em;
            animation: vio-to-send-pulse 1.5s ease-in-out infinite;
        }
        @keyframes vio-to-send-pulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(185, 28, 28, .35); }
            50% { box-shadow: 0 0 0 5px rgba(185, 28, 28, 0); }
        }
        .vio-to-send-badge {
            flex-shrink:0; font-size:11px; font-weight:800; border-radius:999px;
            padding:2px 9px; line-height:1.35; white-space:nowrap;
            background:#fef2f2; color:#b91c1c; border:1px solid #f87171;
        }
        .vio-row-to-send td { background:#fff5f5 !important; }
        .vio-row-to-send:hover td { background:#fee2e2 !important; }
        .vio-row-not-imported td {
            background:#fff7ed !important;
            border-bottom-color:#fed7aa !important;
        }
        .vio-row-not-imported td:first-child {
            box-shadow: inset 4px 0 0 #ea580c;
        }
        .vio-row-not-imported:hover td { background:#ffedd5 !important; }
        .vio-row-imported td {
            background:#f8fafc !important;
            color:#64748b;
        }
        .vio-row-imported:hover td { background:#f1f5f9 !important; }
        .vio-row-imported .vio-chip-ok { opacity:.85; }
        .vio-chip-awaiting {
            background:#ffedd5; color:#9a3412; border:1px solid #fb923c;
            font-weight:800; letter-spacing:.01em;
        }
        .vio-acc-pending {
            border-color:#fdba74;
            box-shadow:0 4px 14px rgba(234,88,12,.08);
        }
        .vio-acc-pending > .vio-acc-head { background:#fff7ed; }
        .vio-acc-pending > .vio-acc-head:hover { background:#ffedd5; }
        .vio-not-imported-badge {
            flex-shrink:0; font-size:11px; font-weight:800; border-radius:999px;
            padding:2px 9px; line-height:1.35; white-space:nowrap;
            background:#ffedd5; color:#9a3412; border:1px solid #fb923c;
        }
        .vio-col-authority-email { min-width: 7.5rem; }
        .vio-footer-bar {
            z-index: 40 !important;
            background: rgba(255,255,255,.92) !important;
            border-top: 1px solid #e2e8f0;
            box-shadow: 0 -12px 40px rgba(34,58,78,.1);
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
        }
        [x-cloak] { display: none !important; }
    </style>

    {{-- Table mounts only after first visit to Table tab (P0). Days mode stays header-only until file expand. --}}
    <div x-data="{ mode: $wire.entangle('browseMode') }">
    <div class="vio-v-tabs" role="tablist" aria-label="Imported layout">
        <button
            type="button"
            class="vio-v-tab"
            :class="mode === 'days' && 'is-active'"
            @click="mode = 'days'"
        >By import day</button>
        <button
            type="button"
            class="vio-v-tab"
            :class="mode === 'table' && 'is-active'"
            @click="mode = 'table'"
        >Table</button>
    </div>

    <div x-show="mode === 'days'">
        <div
            wire:loading.flex
            wire:target="updateWheelsysStatus"
            class="vio-acc-update-banner"
            style="display:none;"
        >
            <span class="vio-acc-update-spin" aria-hidden="true"></span>
            Queuing Wheelsys update…
        </div>
        @if (filled($wheelsysVerifyCacheKey))
            <div
                wire:poll.3s="pollWheelsysVerify"
                class="vio-acc-update-banner"
                style="display:flex;"
            >
                <span class="vio-acc-update-spin" aria-hidden="true"></span>
                Checking Wheelsys in the background…
            </div>
        @endif
        @php $dayGroups = $this->violationDayGroups; @endphp
        @if ($dayGroups === [])
            <p class="text-sm text-gray-500">No imported fines yet.</p>
        @else
            @foreach ($dayGroups as $day)
                @php
                    $dayKey = (string) $day['key'];
                @endphp
                {{-- Alpine day open + sessionStorage so file lazy-load remorph keeps the day open --}}
                <div
                    wire:key="vday-{{ $dayKey }}"
                    x-data="{
                        open: false,
                        init() {
                            try { this.open = sessionStorage.getItem(@js('vio-vday-'.$dayKey)) === '1'; } catch (e) {}
                        },
                        toggle() {
                            this.open = !this.open;
                            try { sessionStorage.setItem(@js('vio-vday-'.$dayKey), this.open ? '1' : '0'); } catch (e) {}
                        }
                    }"
                    :class="{ 'vio-acc-open': open }"
                    @class([
                        'vio-acc-day',
                        'vio-acc-pending' => ($day['not_imported_count'] ?? 0) > 0,
                    ])
                >
                    <div class="vio-acc-head">
                        <button
                            type="button"
                            class="vio-acc-toggle"
                            @click="toggle()"
                        >
                            <svg class="vio-acc-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                            </svg>
                            <div class="min-w-0">
                                <div class="vio-acc-title truncate">{{ $day['title'] }}</div>
                                <div class="vio-acc-sub truncate">{{ $day['subtitle'] }}</div>
                            </div>
                            @if (! empty($day['imported_at_label']))
                                <span class="vio-acc-imported-when">{{ $day['imported_at_label'] }}</span>
                            @endif
                            @if (($day['not_imported_count'] ?? 0) > 0)
                                <span class="vio-not-imported-badge" title="Still awaiting / missing in Wheelsys">
                                    {{ $day['not_imported_count'] }} not imported
                                </span>
                            @endif
                            @if (($day['to_send_count'] ?? 0) > 0)
                                <span class="vio-to-send-badge" title="Authority not informed">
                                    {{ $day['to_send_count'] }} not sent
                                </span>
                            @endif
                            @if (($day['not_imported_count'] ?? 0) === 0)
                                <span class="vio-acc-status">Imported</span>
                            @endif
                        </button>
                        <button
                            type="button"
                            class="vio-acc-update-btn"
                            title="Check Wheelsys import status for this day only"
                            wire:click.stop="updateWheelsysStatus('{{ addcslashes($dayKey, "\\'") }}')"
                            wire:loading.attr="disabled"
                            wire:loading.class="is-updating"
                            wire:target="updateWheelsysStatus('{{ addcslashes($dayKey, "\\'") }}')"
                        >
                            <span wire:loading.remove wire:target="updateWheelsysStatus('{{ addcslashes($dayKey, "\\'") }}')">Update status</span>
                            <span wire:loading.inline-flex wire:target="updateWheelsysStatus('{{ addcslashes($dayKey, "\\'") }}')" style="display:none;align-items:center;gap:6px;">
                                <span class="vio-acc-update-spin" aria-hidden="true"></span>
                                Queuing…
                            </span>
                        </button>
                        <span class="vio-acc-count">{{ $day['fine_count'] }}</span>
                    </div>

                    <div class="vio-acc-day-body" x-show="open" x-cloak>
                            @foreach ($day['files'] as $file)
                                @php
                                    $fileKey = (string) $file['key'];
                                    $fileOpen = $this->isViolationFileLoaded($fileKey);
                                @endphp
                                <div
                                    wire:key="vfile-{{ $fileKey }}"
                                    @class([
                                        'vio-acc',
                                        'vio-acc-open' => $fileOpen,
                                        'vio-acc-pending' => ($file['not_imported_count'] ?? 0) > 0,
                                    ])
                                >
                                    <div class="vio-acc-head">
                                        <button
                                            type="button"
                                            class="vio-acc-toggle"
                                            wire:click="toggleViolationFile('{{ addcslashes($fileKey, "\\'") }}')"
                                        >
                                            <svg class="vio-acc-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                                            </svg>
                                            <div class="min-w-0">
                                                <div class="vio-acc-title truncate">{{ $file['title'] }}</div>
                                                <div class="vio-acc-sub truncate">{{ $file['subtitle'] }}</div>
                                            </div>
                                            @if (! empty($file['imported_at_label']) && ($file['not_imported_count'] ?? 0) === 0)
                                                <span class="vio-acc-imported-when">{{ $file['imported_at_label'] }}</span>
                                            @endif
                                            @if (($file['not_imported_count'] ?? 0) > 0)
                                                <span class="vio-not-imported-badge" title="Still awaiting / missing in Wheelsys">
                                                    {{ $file['not_imported_count'] }} not imported
                                                </span>
                                            @endif
                                            @if (($file['to_send_count'] ?? 0) > 0)
                                                <span class="vio-to-send-badge" title="Authority not informed">
                                                    {{ $file['to_send_count'] }} not sent
                                                </span>
                                            @endif
                                        </button>
                                        <button
                                            type="button"
                                            class="vio-acc-update-btn"
                                            title="Check Wheelsys import status for this file only"
                                            wire:click.stop="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')"
                                            wire:loading.attr="disabled"
                                            wire:loading.class="is-updating"
                                            wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')"
                                        >
                                            <span wire:loading.remove wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')">Update status</span>
                                            <span wire:loading.inline-flex wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')" style="display:none;align-items:center;gap:6px;">
                                                <span class="vio-acc-update-spin" aria-hidden="true"></span>
                                                Updating…
                                            </span>
                                        </button>
                                        <span class="vio-acc-count">{{ (int) ($file['fine_count'] ?? count($file['log_ids'] ?? [])) }}</span>
                                    </div>

                                    @if ($fileOpen)
                                        @include('filament.resources.violation-resource.pages.partials.violation-file-rows', [
                                            'fileKey' => $fileKey,
                                        ])
                                    @endif
                                </div>
                            @endforeach
                    </div>
                </div>
            @endforeach

            <div class="vio-footer-bar fixed inset-x-0 bottom-0">
                <div class="flex max-w-full flex-wrap items-center gap-2 px-3 py-3 lg:px-4">
                    <p class="mr-auto text-xs text-slate-500">
                        Selected <strong class="text-slate-800">{{ count($selectedReplyIds) }}</strong>
                        <span class="text-slate-400">· bulk send only Reply Ready</span>
                    </p>
                    <x-filament::button size="sm" color="gray" wire:click="clearReplySelection">Clear</x-filament::button>
                    <x-filament::button
                        size="sm"
                        color="success"
                        wire:click="sendSelectedReadyReplies"
                        wire:loading.attr="disabled"
                        wire:target="sendSelectedReadyReplies"
                        wire:confirm="Send authority replies for selected Ready rows only?"
                    >
                        <span wire:loading.remove wire:target="sendSelectedReadyReplies">Send selected replies</span>
                        <span wire:loading wire:target="sendSelectedReadyReplies">Sending…</span>
                    </x-filament::button>
                </div>
            </div>
            <div style="height: 4.5rem;"></div>
        @endif
    </div>

    @if ($tableMounted)
        <div x-show="mode === 'table'" x-cloak wire:key="imported-filament-table">
            {{ $this->table }}
        </div>
    @endif
    </div>
</x-filament-panels::page>
