@extends('layouts.app')

@section('title', 'Edit Direktorat')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Direktorat</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('direktorat.index') }}">Direktorat</a></li>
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
                    <h3 class="card-title">Form Edit Direktorat</h3>
                </div>
                <form action="{{ route('direktorat.update', $direktorat) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('direktorat._form')
                </form>
            </div>
        </div>
    </section>
@endsection
