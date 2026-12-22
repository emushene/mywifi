@extends('layouts.admin')

@section('title', 'Edit location')
@section('heading', 'Edit location')
@section('description', 'Update the service area details and availability.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        <form class="flex flex-col gap-6" method="POST" action="{{ route('admin.locations.update', $location) }}">
            @method('PUT')
            @include('admin.locations.form', ['buttonText' => 'Save changes'])
        </form>
    </section>
@endsection
