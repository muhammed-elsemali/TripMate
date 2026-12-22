@extends('layouts.app')

@section('title', __('Log in'))

@section('content')
    <div class="auth-page"><div class="container auth-wrap">
        <div class="auth-head">
            <img src="{{ asset('icons/icon-192.png') }}" alt="">
            <h1>{{ __('Welcome back') }}</h1>
            <p>{{ __('Log in to see your trips.') }}</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="card form-stack" novalidate data-once>
            @csrf

            <x-input name="email" type="email" :label="__('Email')" autocomplete="email" dir="ltr" required autofocus />
            <x-input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />

            <label class="check">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                {{ __('Remember me') }}
            </label>

            <button type="submit" class="btn btn-accent btn-block">{{ __('Log in') }}</button>
        </form>

        <p class="auth-switch">
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}">{{ __('Register') }}</a>
        </p>
    </div></div>
@endsection
