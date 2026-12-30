@extends('layouts.app')

@section('title', 'SIPADI SHS - Draft Nota Dinas')

@section('content')
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark">Draft Nota Dinas</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right mb-0 bg-transparent p-0">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item">Kotak Proses</li>
                        <li class="breadcrumb-item active">Draft Nota Dinas</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Daftar Draft &amp; Perbaikan Nota Dinas</h3>
                    <div class="card-tools ml-auto d-inline-flex align-items-center">
                        <a href="{{ route('rekam.notadinas.create') }}" class="btn btn-success btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Buat Nota Dinas
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="ndDraftTable" class="table table-bordered table-hover w-100" style="min-width: 0 !important;">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 110px;">Tanggal</th>
                                    <th style="width: 220px;">Preview Nomor</th>
                                    <th>Perihal</th>
                                    <th style="width: 150px;">Status</th>
                                    <th style="width: 80px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($initialRows as $row)
                                    <tr>
                                        <td class="text-center">{!! $row['tanggal_html'] !!}</td>
                                        <td>{!! $row['nomor_html'] !!}</td>
                                        <td>{{ $row['perihal'] }}</td>
                                        <td>{!! $row['status_html'] !!}</td>
                                        <td class="text-center">{!! $row['action_html'] !!}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada draft Nota Dinas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(function () {
            if ($('#ndDraftTable tbody tr').length > 1 || ($('#ndDraftTable tbody tr td').length > 1)) {
                $('#ndDraftTable').DataTable({
                    scrollX: false,
                    responsive: false,
                    autoWidth: false,
                    order: [[0, 'desc']],
                    language: { emptyTable: 'Belum ada draft Nota Dinas.' }
                });
            }
        });
    </script>
@endpush
