@extends('layouts.app')

@section('title', 'Master Workflow')

@section('content')
<section class='content-header'><div class='container-fluid'><h1>Master Workflow</h1></div></section>
<section class='content'><div class='container-fluid'><div class='card'><div class='card-header card-header-bumn'><h3 class='card-title'>Daftar Workflow</h3></div><div class='card-body'><div class='table-responsive'><table id='workflowTable' class='table table-bordered table-striped table-sm'><thead><tr><th>No</th><th>Kode</th><th>Nama Workflow</th><th>Deskripsi</th><th>Urutan</th><th>Status</th><th>System</th></tr></thead><tbody>@foreach ($workflows as $workflow)<tr><td>{{ $loop->iteration }}</td><td><code>{{ $workflow->kode_workflow }}</code></td><td>{{ $workflow->nama_workflow }}</td><td>{{ $workflow->deskripsi ?: '-' }}</td><td>{{ $workflow->urutan }}</td><td>{{ $workflow->status_workflow }}</td><td>{{ $workflow->is_system ? 'Ya' : 'Tidak' }}</td></tr>@endforeach</tbody></table></div></div></div></div></section>
@endsection

@push('scripts')
<script>
$(function() {
    $('#workflowTable').DataTable({
        order: [[4, 'asc']],
        paging: true,
        ordering: true,
        responsive: false,
        autoWidth: false,
        scrollX: true,
        info: true,
        pageLength: 10,
        searching: true
    });
});
</script>
@endpush
