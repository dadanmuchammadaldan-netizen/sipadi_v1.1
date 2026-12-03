@extends('layouts.app')

@section('title', 'Edit Dashboard Alert')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Edit Dashboard Alert</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard-alerts.index') }}">Dashboard Alerts</a></li>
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
                    <h3 class="card-title">Form Edit Alert Dashboard</h3>
                </div>
                <form action="{{ route('superadmin.dashboard-alerts.update', $alert) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @include('superadmin.dashboard-alerts._form', ['alert' => $alert])
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                        <a href="{{ route('superadmin.dashboard-alerts.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
