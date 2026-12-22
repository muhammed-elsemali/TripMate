@extends('layouts.app')

@section('title', __('Register'))

@section('content')
    <div class="auth-page"><div class="container auth-wrap">
        <div class="auth-head">
            <img src="{{ asset('icons/icon-192.png') }}" alt="">
            <h1>{{ __('Create your account') }}</h1>
            <p>{{ __('Save your trips and use them on any device.') }}</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="card form-stack" novalidate data-once>
            @csrf

            <x-input name="name" :label="__('Name')" autocomplete="name" required autofocus />
            <x-input name="email" type="email" :label="__('Email')" autocomplete="email" dir="ltr" required />
            <x-input name="password" type="password" :label="__('Password')" autocomplete="new-password" required
                     :hint="__('At least 8 characters, with letters and numbers.')" />
            <x-input name="password_confirmation" type="password" :label="__('Confirm password')"
                     autocomplete="new-password" required />

            <button type="submit" class="btn btn-accent btn-block">{{ __('Register') }}</button>
        </form>

        <p class="auth-switch">
            {{ __('Already have an account?') }}
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        </p>
    </div></div>
@endsection
