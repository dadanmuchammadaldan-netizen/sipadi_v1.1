@extends('layouts.app')

@section('title', 'Tambah Kode Naskah')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tambah Kode Naskah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kode-naskah.index') }}">Kode Naskah</a></li>
                        <li class="breadcrumb-item active">Tambah</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Tambah Kode Naskah</h3>
                </div>
                <form action="{{ route('kode-naskah.store') }}" method="POST">
                    @csrf
                    @include('kode-naskah._form', ['statusOptions' => $statusOptions])
                </form>
            </div>
        </div>
    </section>
@endsection
