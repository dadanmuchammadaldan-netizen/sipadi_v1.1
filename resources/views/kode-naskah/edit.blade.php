@extends('layouts.app')

@section('title', 'Edit Kode Naskah')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Kode Naskah</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('kode-naskah.index') }}">Kode Naskah</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Edit Kode Naskah</h3>
                </div>
                <form action="{{ route('kode-naskah.update', $kodeNaskah) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('kode-naskah._form', ['statusOptions' => $statusOptions])
                </form>
            </div>
        </div>
    </section>
@endsection
