@extends('layouts.app')

@section('title', 'Edit Klasifikasi Arsip')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Klasifikasi Arsip</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('klasifikasi-arsip.index') }}">Klasifikasi Arsip</a>
                        </li>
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
                    <h3 class="card-title">Form Edit Klasifikasi Arsip</h3>
                </div>
                <form action="{{ route('klasifikasi-arsip.update', $klasifikasiArsip) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('klasifikasi-arsip._form', ['statusOptions' => $statusOptions])
                </form>
            </div>
        </div>
    </section>
@endsection
