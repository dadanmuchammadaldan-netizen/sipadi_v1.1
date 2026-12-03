@extends('layouts.app')

@section('title', 'Tambah Perintah Disposisi')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tambah Perintah Disposisi</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('perintah-disposisi.index') }}">Perintah Disposisi</a>
                        </li>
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
                    <h3 class="card-title">Form Tambah Perintah Disposisi</h3>
                </div>
                <form action="{{ route('perintah-disposisi.store') }}" method="POST">
                    @csrf
                    @include('perintah-disposisi._form', ['statusOptions' => $statusOptions])
                </form>
            </div>
        </div>
    </section>
@endsection
