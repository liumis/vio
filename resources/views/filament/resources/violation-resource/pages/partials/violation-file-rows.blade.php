@php
    $logs = $this->logsForViolationFile($fileKey);
    $readyInFile = 0;
    foreach ($logs as $groupLog) {
        if ($this->rowIsBulkSendable($groupLog)) {
            $readyInFile++;
        }
    }
@endphp
<div class="vio-acc-body">
    <div style="display:flex;flex-wrap:wrap;gap:8px;padding:10px 16px;border-bottom:1px solid #f1f5f9;background:#fff;">
        @if ($readyInFile > 0)
            <button
                type="button"
                wire:click="selectReadyInFile('{{ addcslashes($fileKey, "\\'") }}')"
                class="inline-flex items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm"
                style="background:#16a34a;border:0;cursor:pointer;"
            >
                Select ready ({{ $readyInFile }})
            </button>
        @endif
        <button
            type="button"
            wire:click.stop="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')"
            wire:loading.attr="disabled"
            wire:loading.class="is-updating"
            wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')"
            class="vio-acc-update-btn"
            title="Check Wheelsys import status for this file only"
        >
            <span wire:loading.remove wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')">Update status</span>
            <span wire:loading.inline-flex wire:target="updateWheelsysStatus('{{ addcslashes($fileKey, "\\'") }}')" style="display:none;align-items:center;gap:6px;">
                <span class="vio-acc-update-spin" aria-hidden="true"></span>
                Updating…
            </span>
        </button>
    </div>
    <div class="overflow-x-auto">
        <table class="vio-fines-table w-full min-w-[1080px] text-left">
            <thead>
                <tr>
                    <th style="width:2.5rem;"></th>
                    <th>Reply</th>
                    <th>Preview / Send</th>
                    <th class="vio-col-authority-email">Authority email</th>
                    <th>Wheels</th>
                    <th>Imported</th>
                    <th>Vehicle</th>
                    <th>Driver</th>
                    <th>Reference</th>
                    <th>Contract</th>
                    <th>Authority</th>
                    <th>Informavimas</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    @php
                        $reply = \App\Support\FineReplyReadiness::forLog($log);
                        $isEpaslaugos = \App\Support\FineReplyReadiness::isEpaslaugos($log);
                        $needsAuthorityEmail = ! $isEpaslaugos && ! filled($log->email_sent_at);
                        $bulkSendable = $this->rowIsBulkSendable($log);
                        $isImported = $log->wheels_import_status === \App\Models\FineProcessLog::WHEELS_IMPORT_IMPORTED;
                        $docUrl = $log->documentSharePointUrl();
                        $rntPdfUrls = $log->rntContractPdfSharePointUrls();
                        $rntUrl = $rntPdfUrls[0] ?? null;
                        $needsContract = $log->authority?->requiresContract() === true
                            || str_contains(mb_strtolower((string) ($log->authority_name ?? ''), 'UTF-8'), 'julianus');
                        $tvUrl = filled($log->wheels_violation_id)
                            ? \App\Support\WheelsysLoginBridge::trafficViolationUrl((string) $log->wheels_violation_id)
                            : null;
                    @endphp
                    <tr
                        wire:key="vrow-{{ $log->id }}"
                        @class([
                            'vio-row-to-send' => $needsAuthorityEmail && $isImported,
                            'vio-row-not-imported' => ! $isImported,
                            'vio-row-imported' => $isImported && ! $needsAuthorityEmail,
                        ])
                    >
                        <td>
                            <input
                                type="checkbox"
                                value="{{ $log->id }}"
                                wire:model.change="selectedReplyIds"
                                class="rounded border-slate-300"
                                @disabled(! $bulkSendable)
                                title="{{ $bulkSendable ? 'Select for bulk send' : 'Only Ready + Not sent can be bulk-sent' }}"
                                style="{{ $bulkSendable ? '' : 'opacity:.35;cursor:not-allowed;' }}"
                            />
                        </td>
                        <td>
                            @php
                                $bg = $reply['sent'] ? '#e0f2fe' : ($reply['ready'] ? '#dcfce7' : '#fee2e2');
                                $fg = $reply['sent'] ? '#0369a1' : ($reply['ready'] ? '#166534' : '#b91c1c');
                                $dot = $reply['sent'] ? '#0ea5e9' : ($reply['ready'] ? '#22c55e' : '#ef4444');
                            @endphp
                            <span title="{{ $reply['detail'] }}" class="vio-chip" style="background:{{ $bg }};color:{{ $fg }};">
                                <span style="width:8px;height:8px;border-radius:999px;background:{{ $dot }};margin-right:6px;display:inline-block;"></span>
                                {{ $reply['label'] }}
                            </span>
                        </td>
                        <td>
                            @php
                                if ($reply['sent']) {
                                    $btnBg = '#e0f2fe'; $btnFg = '#0369a1'; $btnBd = '#7dd3fc'; $btnLabel = 'Sent';
                                } elseif ($reply['ready']) {
                                    $btnBg = '#ecfdf5'; $btnFg = '#047857'; $btnBd = '#86efac'; $btnLabel = 'Preview / Send';
                                } else {
                                    $btnBg = '#fff7ed'; $btnFg = '#c2410c'; $btnBd = '#fdba74'; $btnLabel = 'Preview / Send';
                                }
                            @endphp
                            <button
                                type="button"
                                wire:click="openInformuoti({{ (int) $log->id }})"
                                title="{{ $reply['detail'] }}"
                                style="display:inline-flex;align-items:center;gap:8px;min-height:2.35rem;padding:6px 12px 6px 10px;border:1px solid {{ $btnBd }};border-radius:10px;background:{{ $btnBg }};color:{{ $btnFg }};cursor:pointer;font-size:12px;font-weight:800;line-height:1.2;white-space:nowrap;"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="width:1.35rem;height:1.35rem;flex-shrink:0;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                                <span>{{ $btnLabel }}</span>
                            </button>
                        </td>
                        <td class="vio-col-authority-email">
                            @if ($isEpaslaugos)
                                <span class="vio-chip vio-chip-slate" title="ANR / ePaslaugos — no authority email">Not needed</span>
                            @elseif ($needsAuthorityEmail)
                                <span class="vio-chip vio-chip-critical" title="Authority not informed yet">Not sent</span>
                            @else
                                <span class="vio-chip vio-chip-ok" title="Authority informed">Sent</span>
                            @endif
                        </td>
                        <td>
                            @if ($isImported)
                                <span class="vio-chip vio-chip-ok">Imported</span>
                            @elseif ($log->wheels_import_status === \App\Models\FineProcessLog::WHEELS_IMPORT_MISSING)
                                <span class="vio-chip vio-chip-warn" style="font-weight:800;">Missing in Wheels</span>
                            @else
                                <span class="vio-chip vio-chip-awaiting">Not imported</span>
                            @endif
                        </td>
                        <td style="font-weight:800;color:{{ $isImported ? '#047857' : '#9a3412' }};font-variant-numeric:tabular-nums;white-space:nowrap;">
                            {{ optional($log->wheels_imported_at)->timezone(config('app.timezone'))?->format('Y-m-d H:i') ?? '—' }}
                        </td>
                        <td style="font-weight:700;">{{ $log->vehicle ?: '—' }}</td>
                        <td>{{ $log->driver_name ?: '—' }}</td>
                        <td>{{ $log->reference ?: '—' }}</td>
                        <td>
                            @php
                                $agr = trim((string) ($log->agr_no ?? ''));
                            @endphp
                            @if ($agr !== '')
                                <span class="vio-chip vio-chip-ok" title="Rental contract">{{ $agr }}</span>
                            @elseif ($needsContract)
                                <span class="vio-chip vio-chip-critical" title="Julianus requires RNT">RNT missing</span>
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($log->authority_name)
                                <span class="vio-chip vio-chip-ok">{{ $log->authority_name }}</span>
                            @else
                                <span style="color:#cbd5e1;">—</span>
                            @endif
                        </td>
                        <td>
                            @include('filament.partials.informavimo-badge', [
                                'deadline' => \App\Support\InformavimoTerminas::forLog($log),
                            ])
                        </td>
                        <td style="white-space:nowrap;">
                            @if ($docUrl)
                                <x-filament::button tag="a" size="xs" color="gray" :href="$docUrl" target="_blank" rel="noopener noreferrer">
                                    Doc
                                </x-filament::button>
                            @endif
                            @if ($rntPdfUrls !== [])
                                @foreach ($rntPdfUrls as $rntIdx => $rntPdfUrl)
                                    @php
                                        $rntTitle = basename(urldecode((string) (parse_url($rntPdfUrl, PHP_URL_PATH) ?: 'contract.pdf')));
                                    @endphp
                                    <x-filament::button
                                        tag="a"
                                        size="xs"
                                        color="warning"
                                        :href="$rntPdfUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        :title="$rntTitle"
                                    >
                                        {{ \App\Models\FineProcessLog::rntContractButtonLabel($rntPdfUrl, $rntIdx, count($rntPdfUrls)) }}
                                    </x-filament::button>
                                @endforeach
                            @endif
                            @if (filled($log->rental_id) && $rntPdfUrls === [])
                                <x-filament::button
                                    size="xs"
                                    color="warning"
                                    wire:click="fetchRntDocs({{ (int) $log->id }})"
                                    wire:loading.attr="disabled"
                                    title="{{ $needsContract ? 'Required for this authority' : 'Optional — save RNT PDFs to SharePoint' }}"
                                >
                                    Fetch contract
                                </x-filament::button>
                            @elseif (filled($log->rental_id) && $rntPdfUrls !== [])
                                <x-filament::button
                                    size="xs"
                                    color="gray"
                                    wire:click="fetchRntDocs({{ (int) $log->id }})"
                                    wire:loading.attr="disabled"
                                    title="Re-fetch RNT attachments from Wheelsys"
                                >
                                    Re-fetch
                                </x-filament::button>
                            @endif
                            @if ($tvUrl)
                                <x-filament::button tag="a" size="xs" color="primary" :href="$tvUrl" target="_blank" rel="noopener noreferrer">
                                    Wheels
                                </x-filament::button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
