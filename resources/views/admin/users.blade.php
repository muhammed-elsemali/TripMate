@extends('admin.layout')

@section('title', 'Users')

@section('content')
    <h1>{{ __('Users') }} <small>({{ $users->count() }}, {{ __('read-only') }})</small></h1>
    <p class="admin-muted">{{ __('Admins are added with: php artisan admin:make email@example.com') }}</p>

    <table class="admin-table">
        <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Registered') }}</th><th>{{ __('Saved trips') }}</th><th>{{ __('Admin') }}</th></tr></thead>
        <tbody>
            @foreach ($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td dir="ltr">{{ $user->email }}</td>
                    <td>{{ $user->created_at->format('Y-m-d') }}</td>
                    <td>{{ $user->trips_count }}</td>
                    <td>{{ $user->is_admin ? __('yes') : __('no') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
