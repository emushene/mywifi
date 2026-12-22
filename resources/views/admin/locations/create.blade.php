@extends('layouts.admin')

@section('title', 'Add location')
@section('heading', 'Add a location')
@section('description', 'Add a service area so that routers and Wi-Fi packages can be organized in the right place.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <form class="flex flex-col gap-6" method="POST" action="{{ route('admin.locations.store') }}">
            @include('admin.locations.form', ['buttonText' => 'Create location'])
        </form>
    </section>
@endsection
