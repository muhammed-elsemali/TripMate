@extends('layouts.app')

@section('title', __('You are offline'))

@section('content')
    <section class="container empty-state">
        <img src="{{ asset('icons/icon-192.png') }}" alt="">
        <h1>{{ __('You are offline') }}</h1>
        <p>{{ __('Check your internet connection and try again.') }}</p>
        <a href="{{ route('home') }}" class="btn btn-primary">{{ __('Try again') }}</a>
    </section>
@endsection
