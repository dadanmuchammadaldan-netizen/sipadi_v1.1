@php
    $tembusanFollowUpRows = collect($tembusanFollowUpRows ?? []);
@endphp

@if ($tembusanFollowUpRows->isNotEmpty())
    <div class="history-list history-follow-up-list mt-3">

        @foreach ($tembusanFollowUpRows as $tembusanFollowUp)
            @php
                $followUp = $tembusanFollowUp->follow_up_disposisi_memo ?? null;
                $followUpDetails = collect($followUp?->detail ?? []);
                $followUpTembusan = collect($followUp?->tembusanDisposisiMemo ?? []);
                $followUpRead = $tembusanFollowUp->dilihat_tembusan_at !== null;
                $followUpDone = $followUp instanceof \App\Models\DisposisiMemo;
                $isFollowUpTembusan = (string) ($followUp?->source ?? '') === \App\Models\DisposisiMemo::SOURCE_TEMBUSAN;
                $followUpRecipientLabel = $isFollowUpTembusan
                    ? 'Kepada Tembusan Disposisi:'
                    : 'Kepada Penerima Disposisi:';
                $followUpCommands = $followUpDetails
                    ->flatMap(fn ($followUpDetail) => $followUpDetail->perintahDisposisiItems())
                    ->filter()
                    ->unique()
                    ->values();
                $followUpNotes = $followUpDetails
                    ->map(fn ($followUpDetail) => $followUpDetail->catatanDisposisiText())
                    ->filter()
                    ->unique()
                    ->values();
                $followUpResponses = $followUpDetails
                    ->map(fn ($followUpDetail) => trim((string) ($followUpDetail->tanggapan ?? '')))
                    ->filter()
                    ->unique()
                    ->values();
                $followUpDate = $followUp?->tanggal_mulai
                    ?? $followUpDetails->first()?->tanggal;
            @endphp

            @if ($followUp instanceof \App\Models\DisposisiMemo)
                <div class="history-item history-follow-up-item">
                    <div class="history-badge" style="background:#0d6efd;">
                        <i class="fas fa-share"></i>
                    </div>
                    <div class="history-title">
                        Dari:
                        {{ $assignmentDisplayLabel(
                            $followUp?->assignment_snapshot,
                            $followUp?->pembuat,
                            $followUp?->jabatan_snapshot
                        ) }}
                    </div>

                    <span class="history-label">{{ $followUpRecipientLabel }}</span>
                    <div class="history-value">
                        {{ $assignmentDisplayLabel(
                            $tembusanFollowUp->assignment_snapshot,
                            $tembusanFollowUp->karyawan,
                            $tembusanFollowUp->jabatan_snapshot
                        ) }}
                    </div>
                    <div class="history-status-row">
                        <span class="history-status-badge {{ $followUpRead ? 'is-success' : 'is-danger' }}">
                            {{ $followUpRead ? 'Sudah Dibaca' : 'Belum Dibaca' }}
                        </span>
                        <span class="history-status-badge {{ $followUpDone ? 'is-success' : 'is-warning' }}">
                            {{ $followUpDone ? 'Sudah Tindaklanjut' : 'Belum Tindaklanjut' }}
                        </span>
                    </div>

                    @if ($followUpDone)
                        <div class="history-meta-box mt-3">
                            <div class="history-status">
                                <div>
                                    <span class="history-recipient-label">Kepada Penerima Disposisi:</span>
                                    @if ($followUpDetails->isNotEmpty())
                                        <ol class="mb-0 pl-3">
                                            @foreach ($followUpDetails as $followUpDetail)
                                                <li>{{ $assignmentDisplayLabel(
                                                    $followUpDetail->kepada_assignment_snapshot,
                                                    $followUpDetail->kepada,
                                                    $followUpDetail->kepada_jabatan_snapshot
                                                ) }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        -
                                    @endif
                                </div>

                                <div class="history-label">Perintah Disposisi:</div>
                                <div class="history-value">
                                    @if ($followUpCommands->isNotEmpty())
                                        <ol class="mb-0 pl-3">
                                            @foreach ($followUpCommands as $followUpCommand)
                                                <li>{{ $followUpCommand }}</li>
                                            @endforeach
                                        </ol>
                                    @else
                                        -
                                    @endif
                                </div>

                                @if ($followUpTembusan->isNotEmpty())
                                    <div class="history-label">Tembusan Disposisi:</div>
                                    <div class="history-value">
                                        <ol class="mb-0 pl-3">
                                            @foreach ($followUpTembusan as $followUpTembusanRow)
                                                <li>{{ $assignmentDisplayLabel(
                                                    $followUpTembusanRow->assignment_snapshot,
                                                    $followUpTembusanRow->karyawan,
                                                    $followUpTembusanRow->jabatan_snapshot
                                                ) }}</li>
                                            @endforeach
                                        </ol>
                                    </div>
                                @endif

                                @if ($followUpNotes->isNotEmpty())
                                    <div class="history-label">Catatan Disposisi:</div>
                                    <div class="history-value">{{ $followUpNotes->implode('; ') }}</div>
                                @endif

                                @if ($followUpResponses->isNotEmpty())
                                    <div class="history-response-box">
                                        <strong>Tanggapan:</strong> {{ $followUpResponses->implode('; ') }}
                                    </div>
                                @endif

                                <div class="mt-2">Tanggal: {{ $followUpDate ? \Illuminate\Support\Carbon::parse($followUpDate)->format('d-m-Y') : '-' }}</div>
                            </div>
                        </div>
                    @else
                        <div class="history-value font-italic mt-2">Belum ada tindak lanjut tembusan disposisi.</div>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
@endif
