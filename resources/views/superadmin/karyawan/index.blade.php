@extends('layouts.app')

@section('title', 'Master Karyawan')

@push('styles')
    <style>
        .karyawan-table-scroll {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            margin-bottom: 0.75rem;
        }
        #karyawanTable {
            width: 100% !important;
            margin-bottom: 0 !important;
        }
    </style>
@endpush

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0">Master Karyawan</h1>
                </div>
                <div class="col-sm-6">
                    <div class="float-sm-right d-flex align-items-center">
                        <a href="{{ route('superadmin.manage') }}" class="btn btn-outline-secondary btn-sm mr-2">
                            <i class="fas fa-arrow-left mr-1"></i> Kembali ke Kelola Master Data
                        </a>
                        <ol class="breadcrumb mb-0 bg-transparent p-0">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('superadmin.manage') }}">Kelola Master Data</a></li>
                            <li class="breadcrumb-item active">Karyawan</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            @if(!empty($statusFilter))
                <div class="alert alert-info d-flex justify-content-between align-items-center py-2 px-3 mb-3">
                    <div>
                        <i class="fas fa-filter mr-1"></i>
                        Menampilkan <strong>{{ count($karyawans) }}</strong> user dengan status: <strong>{{ ucfirst($statusFilter) }}</strong>
                    </div>
                    <a href="{{ route('superadmin.karyawan.index') }}" class="btn btn-sm btn-secondary font-weight-bold" style="background-color: #64748b; border-color: #475569; color: #ffffff;">
                        <i class="fas fa-times mr-1"></i> Reset Filter
                    </a>
                </div>
            @endif

            <div class="card">
                <div class="card-header card-header-bumn d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Daftar Karyawan</h3>
                    <div class="card-tools ml-auto d-flex align-items-center" style="gap: 8px;">
                        <div class="dropdown">
                            <button class="btn btn-success btn-sm dropdown-toggle font-weight-bold" type="button" id="dropdownExportKaryawan" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-file-export mr-1"></i> Export Data
                            </button>
                            <div class="dropdown-menu dropdown-menu-right shadow" aria-labelledby="dropdownExportKaryawan" style="min-width: 220px;">
                                <h6 class="dropdown-header font-weight-bold text-dark px-3 py-1">Pilih Format File:</h6>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.karyawan.export', ['format' => 'xlsx', 'status' => request('status')]) }}">
                                    <i class="far fa-file-excel text-success mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">Excel (.xlsx)</div>
                                        <small class="text-muted">Rapi & direkomendasikan</small>
                                    </div>
                                </a>
                                <div class="dropdown-divider my-1"></div>
                                <a class="dropdown-item py-2 px-3 d-flex align-items-center" href="{{ route('superadmin.karyawan.export', ['format' => 'csv', 'status' => request('status')]) }}">
                                    <i class="fas fa-file-csv text-primary mr-2 fa-lg"></i>
                                    <div>
                                        <div class="font-weight-bold text-dark">CSV (.csv)</div>
                                        <small class="text-muted">Format teks universal</small>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <a href="{{ route('superadmin.karyawan.create') }}" class="btn btn-primary btn-sm font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Tambah Karyawan
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <table id="karyawanTable" class="table table-bordered table-striped table-sm">
                        <thead>
                            <tr>
                                <th style="width: 65px;" class="text-center">ID</th>
                                <th>Nama Karyawan</th>
                                <th>Jabatan Aktif</th>
                                <th style="width: 130px;" class="text-center">Jenis</th>
                                <th style="width: 100px;" class="text-center">Status</th>
                                <th style="width: 120px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($karyawans as $row)
                                @php
                                    $activeAssignment = $row->resolvedActiveAssignment;
                                @endphp
                                <tr>
                                    <td class="text-center font-weight-bold text-secondary" data-order="{{ $row->id_karyawan }}">
                                        {{ $row->id_karyawan }}
                                    </td>
                                    <td>
                                        <div class="font-weight-bold">{{ $row->nama_karyawan }}</div>
                                        <small class="text-muted"><i class="fas fa-id-card mr-1"></i>NIK: {{ $row->nik }}</small>
                                    </td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $activeAssignment?->jabatan?->nama_jabatan ?? '-' }}</div>
                                        @if($activeAssignment?->jabatan?->direktorat)
                                            <small class="text-muted"><i class="fas fa-sitemap mr-1"></i>{{ $activeAssignment->jabatan->direktorat->nama_direktorat }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($activeAssignment)
                                            <span class="badge badge-info">{{ $activeAssignment->assignmentType?->display_name ?? 'Definitif' }}</span>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($row->status_id == 1)
                                            <span class="badge badge-success">Aktif</span>
                                        @else
                                            <span class="badge badge-secondary">{{ $row->status?->nama_status ?? 'Non Aktif' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center align-items-center" style="gap: 6px;">
                                            <a href="{{ route('superadmin.karyawan.show', $row->id_karyawan) }}" class="btn btn-sm btn-info" title="Detail" style="border-radius: 4px; width: 31px; height: 31px; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                                                <i class="far fa-eye"></i>
                                            </a>
                                            <a href="{{ route('superadmin.karyawan.edit', $row->id_karyawan) }}" class="btn btn-sm btn-warning" title="Edit" style="border-radius: 4px; width: 31px; height: 31px; display: inline-flex; align-items: center; justify-content: center; padding: 0;">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if(auth()->user()?->isSuperAdmin())
                                                @if((int) $row->id_karyawan === (int) auth()->id())
                                                    <button type="button" class="btn btn-sm btn-secondary disabled" title="Tidak dapat menonaktifkan akun sendiri" style="border-radius: 4px; width: 31px; height: 31px; display: inline-flex; align-items: center; justify-content: center; padding: 0;" disabled>
                                                        <i class="fas fa-user-slash"></i>
                                                    </button>
                                                @elseif((int) $row->status_id === 1)
                                                    <button type="button" class="btn btn-sm btn-warning btn-deactivate-karyawan" title="Nonaktifkan Karyawan" style="border-radius: 4px; width: 31px; height: 31px; display: inline-flex; align-items: center; justify-content: center; padding: 0;" data-url="{{ route('superadmin.karyawan.destroy', $row->id_karyawan) }}" data-name="{{ $row->nama_karyawan }}" data-nik="{{ $row->nik }}">
                                                        <i class="fas fa-user-slash"></i>
                                                    </button>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-secondary disabled" title="Karyawan sudah Non Aktif (Buka menu Edit untuk mengaktifkan kembali)" style="border-radius: 4px; width: 31px; height: 31px; display: inline-flex; align-items: center; justify-content: center; padding: 0;" disabled>
                                                        <i class="fas fa-user-slash"></i>
                                                    </button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">Belum ada data karyawan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal Konfirmasi Nonaktifkan Karyawan -->
    <div class="modal fade" id="modalDeactivateKaryawan" tabindex="-1" role="dialog" aria-labelledby="modalDeactivateKaryawanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title font-weight-bold text-dark" id="modalDeactivateKaryawanLabel">
                        <i class="fas fa-exclamation-triangle mr-2"></i> Konfirmasi Nonaktifkan Karyawan
                    </h5>
                    <button type="button" class="close text-dark" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formDeactivateKaryawan" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <div class="modal-body p-4">
                        <p class="mb-3 text-secondary">Apakah Anda yakin ingin menonaktifkan akun karyawan berikut?</p>
                        <div class="alert alert-light border p-3 mb-3" style="background-color: #f8fafc; border-color: #e2e8f0;">
                            <div class="font-weight-bold text-dark" id="deactivateNamaKaryawan" style="font-size: 1.1rem;">-</div>
                            <small class="text-muted"><i class="fas fa-id-card mr-1"></i>NIK: <span id="deactivateNikKaryawan">-</span></small>
                        </div>
                        <div class="callout callout-warning py-2 px-3 mb-0" style="font-size: 0.875rem; background-color: #fff9e6; border-left-color: #f59e0b;">
                            <i class="fas fa-info-circle text-warning mr-1"></i>
                            <strong>Dampak Sistem:</strong> Seluruh penugasan jabatan (definitif/PLH/PLT) yang sedang aktif akan diakhiri. Jika terdapat dokumen pending yang belum ada pengganti jabatannya, sistem akan menampilkan peringatan.
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between bg-light">
                        <button type="button" class="btn btn-default font-weight-bold" data-dismiss="modal">
                            <i class="fas fa-times mr-1"></i> Batal
                        </button>
                        <button type="submit" class="btn btn-warning font-weight-bold px-3">
                            <i class="fas fa-user-slash mr-1"></i> Ya, Nonaktifkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function() {
            // Click handler untuk Modal Konfirmasi Nonaktifkan Karyawan
            $(document).on('click', '.btn-deactivate-karyawan', function(e) {
                e.preventDefault();
                var url = $(this).data('url');
                var name = $(this).data('name');
                var nik = $(this).data('nik');

                $('#deactivateNamaKaryawan').text(name);
                $('#deactivateNikKaryawan').text(nik ? nik : '-');
                $('#formDeactivateKaryawan').attr('action', url);
                $('#modalDeactivateKaryawan').modal('show');
            });

            $('#karyawanTable').DataTable({
                dom: "<'row align-items-center mb-2'<'col-12 col-md-6'l><'col-12 col-md-6'f>>" +
                     "<'row'<'col-12'<'karyawan-table-scroll'tr>>>" +
                     "<'row align-items-center mt-2'<'col-12 col-md-5'i><'col-12 col-md-7'p>>",
                order: [[0, 'asc']],
                lengthMenu: [10, 25, 50, 100],
                paging: true,
                ordering: true,
                responsive: false,
                autoWidth: false,
                scrollX: false,
                info: true,
                pageLength: 10,
                searching: true,
                language: {
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    emptyTable: 'Belum ada data karyawan',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: {
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                }
            });
        });
    </script>
@endpush
