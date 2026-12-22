@extends('layouts.admin')

@section('title', 'Edit package')
@section('heading', 'Edit Wi-Fi package')
@section('description', 'Adjust this plan’s location, price, validity, or connection speed.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @include('admin.packages.form', [
            'action' => route('admin.packages.update', $package),
            'method' => 'PUT',
            'buttonText' => 'Save changes',
        ])
    </section>
@endsection
