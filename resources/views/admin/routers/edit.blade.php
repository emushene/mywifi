@extends('layouts.admin')

@section('title', 'Edit router')
@section('heading', 'Edit router')
@section('description', 'Update this device’s network details and connection settings.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <form class="flex flex-col gap-6" method="POST" action="{{ route('admin.routers.update', $router) }}">
            @method('PUT')
            @include('admin.routers.form', ['buttonText' => 'Save changes'])
        </form>
    </section>
@endsection
