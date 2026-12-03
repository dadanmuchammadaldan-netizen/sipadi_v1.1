@extends('layouts.app')

@section('title', 'Tambah Sifat Agenda')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Tambah Sifat Agenda</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('sifat-agenda.index') }}">Sifat Agenda</a></li>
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
                    <h3 class="card-title">Form Tambah Sifat Agenda</h3>
                </div>
                <form action="{{ route('sifat-agenda.store') }}" method="POST">
                    @csrf
                    @include('sifat-agenda._form', ['statusOptions' => $statusOptions])
                </form>
            </div>
        </div>
    </section>
@endsection
