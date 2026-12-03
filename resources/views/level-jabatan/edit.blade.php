@extends('layouts.app')

@section('title', 'Edit Level Jabatan')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Level Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('level-jabatan.index') }}">Level Jabatan</a></li>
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
                    <h3 class="card-title">Form Edit Level Jabatan</h3>
                </div>
                <form action="{{ route('level-jabatan.update', $levelJabatan) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('level-jabatan._form')
                </form>
            </div>
        </div>
    </section>
@endsection
