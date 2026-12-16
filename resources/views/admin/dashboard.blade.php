@extends('layouts.admin')

@section('title', 'Admin')

@section('content')
    <div class="card panel-card">
        <div class="card-body">
            <h1 class="page-title">Admin area</h1>
            <p class="mb-0">Only users with the <strong>admin</strong> role can see this page.</p>
        </div>
    </div>
@endsection
