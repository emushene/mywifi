@extends('layouts.admin')

@section('title', 'Add router')
@section('heading', 'Add a router')
@section('description', 'Register a MikroTik device and its connection details for one of your service locations.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <form class="flex flex-col gap-6" method="POST" action="{{ route('admin.routers.store') }}">
            @include('admin.routers.form', ['buttonText' => 'Save router'])
        </form>
    </section>
@endsection
