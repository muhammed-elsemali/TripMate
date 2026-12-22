@extends('layouts.app')

@section('title', __('Guides'))

@section('content')
    <section class="page-head">
        <div class="container">
            <h1><x-icon name="book" class="icon" /> {{ __('Guides') }}</h1>
            <p>{{ __('Short, honest guides. Every point shows where it comes from and when it was last checked.') }}</p>
        </div>
    </section>

    <div class="container guide-page is-wide">
        <div class="audience-grid">
            @foreach ($guides as $guide)
                <a href="{{ route('guides.show', $guide) }}" @class(['card', 'audience-card', 'is-mine' => $type && $guide->audience === $type]) data-reveal>
                    <span class="choice-icon"><x-icon :name="$guide->audience->icon()" /></span>
                    <span class="audience-text">
                        @if ($type && $guide->audience === $type)
                            <span class="badge badge-accent">{{ __('For you') }}</span>
                        @endif
                        <strong>{{ $guide->t('title') }}</strong>
                        <small>{{ $guide->t('summary') }}</small>
                    </span>
                    <x-icon name="chevron" class="icon icon-xs flip-ltr" />
                </a>
            @endforeach
        </div>

        <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('These guides give no legal, immigration, medical or tax advice. Rules change: always check the official source.') }}</p>
    </div>
@endsection
