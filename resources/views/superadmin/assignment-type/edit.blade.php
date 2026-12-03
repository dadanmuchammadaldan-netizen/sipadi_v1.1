@extends('layouts.app')

@section('title', 'Edit Assignment Type')

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <h1>Edit Assignment Type</h1>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header card-header-bumn">
                    <h3 class="card-title">Form Assignment Type</h3>
                </div>
                <form action="{{ route('superadmin.assignment-type.update', $assignmentType->id_assignment_type) }}" method="POST">
                    @method('PUT')
                    <div class="card-body">
                        @include('superadmin.assignment-type._form')
                    </div>
                </form>
            </div>
        </div>
    </section>
@endsection
