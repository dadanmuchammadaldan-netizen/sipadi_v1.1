@extends('layouts.guest')

@section('title', 'SiPadi SHS | Pilih Assignment')

@push('styles')
<style>
    .assignment-select-overlay {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        background: rgba(0, 0, 0, .45);
        z-index: 20;
    }

    .assignment-select-card {
        width: min(560px, 100%);
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 18px 50px rgba(15, 23, 42, .28);
        overflow: hidden;
        font-family: 'Poppins', sans-serif;
    }

    .assignment-select-header {
        display: flex;
        align-items: center;
        gap: .75rem;
        padding: 1.1rem 1.25rem;
        color: #fff;
        background: #0d8bfd;
        font-weight: 800;
        font-size: 1.15rem;
    }

    .assignment-select-body {
        padding: 1.25rem;
    }

    .assignment-option {
        display: flex;
        gap: .8rem;
        width: 100%;
        padding: 1rem;
        border: 1px solid #d9e2ec;
        border-radius: 8px;
        cursor: pointer;
        transition: .15s ease;
    }

    .assignment-option + .assignment-option {
        margin-top: .75rem;
    }

    .assignment-option:hover,
    .assignment-option:has(input:checked) {
        border-color: #0d8bfd;
        background: #f0f8ff;
    }

    .assignment-option input {
        margin-top: .3rem;
        accent-color: #0d8bfd;
    }

    .assignment-title {
        color: #1f2937;
        font-weight: 800;
        line-height: 1.35;
    }

    .assignment-meta {
        color: #6b7280;
        font-weight: 700;
        margin-top: .25rem;
    }

    .assignment-actions {
        display: flex;
        justify-content: flex-end;
        gap: .5rem;
        padding: 1rem 1.25rem 1.25rem;
    }

    .assignment-btn {
        border: 0;
        border-radius: 6px;
        padding: .65rem 1rem;
        font-weight: 800;
        cursor: pointer;
    }

    .assignment-btn-primary {
        color: #fff;
        background: #0d8bfd;
    }
</style>
@endpush

@section('content')
<div class="assignment-select-overlay">
    <form method="POST" action="{{ route('assignment.select.store') }}" class="assignment-select-card">
        @csrf

        <div class="assignment-select-header">
            <span>👥</span>
            <span>Pilih Jabatan Aktif</span>
        </div>

        <div class="assignment-select-body">
            @foreach ($assignments as $assignment)
                @php
                    $jabatan = $assignment->jabatan;
                    $direktorat = $jabatan?->direktorat?->nama_direktorat;
                    $assignmentLabel = $assignment->assignmentType?->display_name;
                    $assignmentCode = strtoupper((string) ($assignment->assignmentType?->code ?? ''));
                    $showAssignmentLabel = $assignmentLabel && $assignmentCode !== 'DEFINITIF' && strtolower((string) $assignmentLabel) !== 'definitif';
                    $jabatanLabel = trim(($showAssignmentLabel ? $assignmentLabel . ' ' : '') . ($jabatan?->nama_jabatan ?? '-'));
                    $checked = (int) $currentAssignmentId === (int) $assignment->id || ($currentAssignmentId <= 0 && $loop->first);
                @endphp
                <label class="assignment-option">
                    <input type="radio" name="assignment_id" value="{{ $assignment->id }}" @checked($checked) required>
                    <span>
                        <span class="assignment-title">{{ $jabatanLabel }}</span>
                        @if ($direktorat)
                            <span class="assignment-meta">{{ $direktorat }}</span>
                        @endif
                    </span>
                </label>
            @endforeach
        </div>

        <div class="assignment-actions">
            <button type="submit" class="assignment-btn assignment-btn-primary">Gunakan Assignment</button>
        </div>
    </form>
</div>
@endsection
