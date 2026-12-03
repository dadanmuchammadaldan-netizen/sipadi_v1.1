@extends('layouts.app')

@section('title', 'Edit Jabatan')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Jabatan</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('jabatan.index') }}">Jabatan</a></li>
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
                    <h3 class="card-title">Form Edit Jabatan</h3>
                </div>
                <form action="{{ route('jabatan.update', $jabatan) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('jabatan._form')
                </form>
            </div>
        </div>
    </section>
@endsection
