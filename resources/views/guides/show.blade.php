@extends('layouts.app')

@section('title', $guide->t('title'))

@section('content')
    <section class="page-head">
        <div class="container">
            <p><a href="{{ route('guides.index') }}" class="link-more"><x-icon name="chevron" class="icon icon-xs flip-rtl" /> {{ __('All guides') }}</a></p>
            <h1><x-icon :name="$guide->audience->icon()" class="icon" /> {{ $guide->t('title') }}</h1>
            <p>{{ $guide->t('summary') }}</p>
        </div>
    </section>

    <div class="container guide-page">
        <ol class="guide-items">
            @foreach ($guide->items as $item)
                <li class="card guide-item" id="item-{{ $item->position }}" data-reveal>
                    <h2>{{ $item->t('heading') }}</h2>
                    <p>{{ $item->t('body') }}</p>
                    @if ($item->needs_check)
                        <p class="leg-check"><x-icon name="warning" class="icon icon-xs" /> {{ __('Not confirmed yet: check the source before you rely on it.') }}</p>
                    @endif
                    <p class="guide-source">
                        @if ($item->source_url)
                            {{ __('Source:') }}
                            <a href="{{ $item->isExternalSource() ? $item->source_url : url($item->source_url) }}"
                               @if ($item->isExternalSource()) target="_blank" rel="noopener noreferrer" @endif
                               dir="auto">{{ $item->source_name ?: $item->source_url }}@if ($item->isExternalSource()) ↗@endif</a>
                        @elseif ($item->source_name)
                            {{ __('Source:') }} <span dir="auto">{{ $item->source_name }}</span>
                        @endif
                        <span class="guide-checked">
                            · @if ($item->verified_at)
                                {{ __('Last checked: :date', ['date' => $item->verified_at->translatedFormat('j F Y')]) }}
                            @else
                                {{ __('Not checked yet') }}
                            @endif
                        </span>
                    </p>
                </li>
            @endforeach
        </ol>

        <p class="honesty-note"><x-icon name="info" class="icon icon-xs" /> {{ __('These guides give no legal, immigration, medical or tax advice. Rules change: always check the official source.') }}</p>

        @if ($others->isNotEmpty())
            <section aria-labelledby="other-guides">
                <h2 id="other-guides">{{ __('Other guides') }}</h2>
                <ul class="guide-links">
                    @foreach ($others as $other)
                        <li><a href="{{ route('guides.show', $other) }}" class="link-more"><x-icon :name="$other->audience->icon()" class="icon icon-xs" /> {{ $other->t('title') }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
