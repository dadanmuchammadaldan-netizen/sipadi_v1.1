@extends('layouts.app')

@section('title', 'SIPADI SHS - Edit Memo')

@section('content')

    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6"><b>Edit Memorandum</b></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item active">Edit Memo</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body">
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Informasi</h5>
                        <p class="mb-0">
                            Edit detail memorandum Anda di <strong>Kotak Proses</strong>.
                            Klik tombol di bawah untuk melanjutkan.
                        </p>
                    </div>

                    <div class="text-center">
                        <a href="{{ route('kotakproses.memorandum.draft') }}" class="btn btn-primary btn-lg">
                            <i class="fas fa-inbox"></i> Buka Kotak Proses
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

@endsection
