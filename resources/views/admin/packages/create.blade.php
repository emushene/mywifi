@extends('layouts.admin')

@section('title', 'Add package')
@section('heading', 'Add a Wi-Fi package')
@section('description', 'Create a customer plan with straightforward pricing and service limits.')

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
        @include('admin.packages.form', [
            'action' => route('admin.packages.store'),
            'method' => 'POST',
            'buttonText' => 'Create package',
        ])
    </section>
@endsection
