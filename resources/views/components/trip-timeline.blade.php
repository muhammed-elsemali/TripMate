{{--
    The plan timeline: summary, "why this plan", honest notes, then start → legs → stops → end.
    It reads a SNAPSHOT array (App\Services\Trips\TripSnapshot), so the same component shows:
      - a fresh plan (/plan/result),
      - a saved trip (/trips/{id}),
      - a shared trip (/t/{token}).

    Usage:
        <x-trip-timeline :snapshot="$snapshot" />
        <x-trip-timeline :snapshot="$snapshot" :another-idea="fn ($slug) => url(...)" />

    $anotherIdea: optional function that returns the "Another idea" link for a stop slug.
--}}
@props(['snapshot', 'anotherIdea' => null])

@php
    use App\Enums\Area;
    use App\Enums\Category;
    use App\Enums\TransportMode;
    use App\Services\Trips\TripSnapshot;
    use App\Support\Duration;
    use App\Support\Fare;

    $s = $snapshot;
    $totals = $s['totals'];
    $mapsUrl = fn (array $stop) => 'https://www.google.com/maps/search/?api=1&query='.$stop['lat'].','.$stop['lng'];
@endphp

{{-- ===== Summary ===== --}}
<section class="card plan-summary" aria-label="{{ __('Summary') }}">
    <div class="summary-time">
        <strong>{{ $s['starts_at'] }} – {{ $s['ends_at'] }}</strong>
        <span>{{ __('about :time in total', ['time' => Duration::format($totals['travel'] + $totals['visit'])]) }}</span>
    </div>
    <dl class="summary-facts">
        <div><dt><x-icon name="map-pin" class="icon icon-sm" /> {{ __('Stops') }}</dt><dd>{{ count($s['stops']) }}</dd></div>
        <div><dt><x-icon name="walk" class="icon icon-sm" /> {{ __('Walking') }}</dt><dd>{{ Duration::format($totals['walking']) }}</dd></div>
        <div><dt><x-icon name="tram" class="icon icon-sm" /> {{ __('Rides') }}</dt><dd>{{ $totals['rides'] }}</dd></div>
        <div><dt><x-icon name="wallet" class="icon icon-sm" /> {{ __('Transport cost') }}</dt><dd>{{ Fare::label((float) $totals['fare_units']) }}</dd></div>
    </dl>

    <details class="why" open>
        <summary>{{ __('Why this plan?') }}</summary>
        <ul>
            @foreach (TripSnapshot::reasons($s) as $reason)
                <li>{{ $reason }}</li>
            @endforeach
        </ul>
    </details>
</section>

{{-- ===== Notes (always honest) ===== --}}
<section class="notes" aria-label="{{ __('Notes') }}">
    @if ($s['needs_check'])
        <p class="note note-warning" data-note="timetable">
            <x-icon name="warning" class="icon icon-sm" />
            {{ __('Check the timetable before you go: this plan uses a ferry, boat or bus whose times we could not confirm.') }}
        </p>
    @endif
    <p class="note" data-note="approximate">
        <x-icon name="clock" class="icon icon-sm" />
        {{ __('Times are approximate, without waiting time.') }}
    </p>
    <p class="note" data-note="opening">
        <x-icon name="info" class="icon icon-sm" />
        {{ __('Opening days and hours are not checked. Verify before you go.') }}
    </p>
</section>

{{-- ===== Timeline ===== --}}
<ol class="timeline">
    <li class="tl-start">
        <span class="tl-dot"><x-icon name="flag" class="icon icon-sm" /></span>
        <div>
            <time>{{ $s['starts_at'] }}</time>
            <strong>{{ __('Start: :place', ['place' => TripSnapshot::name($s['start']['names'])]) }}</strong>
        </div>
    </li>

    @foreach ($s['stops'] as $i => $stop)
        @php
            $category = Category::from($stop['category']);
            $area = Area::tryFrom($stop['area']);
        @endphp

        {{-- How to get there --}}
        <li class="tl-legs">
            <ul class="legs">
                @forelse ($stop['route']['legs'] as $leg)
                    @php $mode = TransportMode::from($leg['mode']); @endphp
                    <li @class(['leg', 'leg-walk' => $mode->isWalk()])>
                        <span class="leg-icon"><x-icon :name="$mode->icon()" class="icon icon-sm" /></span>
                        <span class="leg-text">
                            <strong>{{ TripSnapshot::legTitle($leg) }}</strong>
                            <span>{{ TripSnapshot::name($leg['from']) }} → {{ TripSnapshot::name($leg['to']) }}</span>
                        </span>
                        <span class="leg-min">{{ Duration::format($leg['minutes']) }}</span>
                        {{-- Driver card for the END of this leg. Walking / metro: "Ask for directions" instead. --}}
                        @if (! empty($leg['to_code']))
                            @php $ask = in_array($mode, [TransportMode::Walk, TransportMode::Metro], true); @endphp
                            <a href="{{ route('driver.show', ['destination' => $leg['to_code'], 'mode' => $ask ? 'ask' : null]) }}"
                               @class(['leg-driver', 'leg-driver-light' => $ask])>
                                <x-icon :name="$ask ? 'walk' : 'car'" class="icon icon-xs" />
                                {{ $ask ? __('Ask for directions') : __('Show the driver card') }}
                            </a>
                        @endif
                        @if ($leg['needs_check'])
                            <span class="leg-check"><x-icon name="warning" class="icon icon-xs" /> {{ __('Check the timetable') }}</span>
                        @endif
                    </li>
                @empty
                    <li class="leg leg-walk"><span class="leg-text">{{ __('You are already here.') }}</span></li>
                @endforelse
            </ul>
        </li>

        {{-- The stop --}}
        <li class="tl-stop" data-reveal>
            <span class="tl-dot tl-num">{{ $i + 1 }}</span>
            <article class="stop-card">
                <div class="stop-media">
                    <x-place-media :slug="$stop['slug']" :name="TripSnapshot::name($stop['names'])" :category="$category" :seed="crc32($stop['slug']) % 97" size="sm" />
                </div>
                <div class="stop-body">
                    <div class="stop-main">
                    <p class="stop-time">
                        <time>{{ $stop['arrive'] }}</time>
                        <span>{{ __('visit :time', ['time' => Duration::format($stop['visit_minutes'])]) }} · {{ __('leave about :time', ['time' => $stop['leave']]) }}</span>
                    </p>
                    <h2><a href="{{ route('places.show', $stop['slug']) }}">{{ TripSnapshot::name($stop['names']) }}</a></h2>
                    <p class="stop-meta">
                        <span class="badge"><x-icon :name="$category->icon()" class="icon icon-xs" /> {{ $category->label() }}</span>
                        @if ($area) <span>{{ $area->label() }}</span> @endif
                    </p>
                    </div>
                    <div class="stop-actions">
                        <a href="{{ $mapsUrl($stop) }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline">
                            <x-icon name="map" class="icon icon-xs" /> {{ __('Open in Google Maps') }}
                        </a>
                        @if ($anotherIdea)
                            <a href="{{ $anotherIdea($stop['slug']) }}" class="btn btn-sm btn-ghost" data-loading-link>
                                <x-icon name="refresh" class="icon icon-xs" /> {{ __('Another idea') }}
                            </a>
                        @endif
                    </div>
                </div>
            </article>
        </li>
    @endforeach

    <li class="tl-end">
        <span class="tl-dot"><x-icon name="check" class="icon icon-sm" /></span>
        <div>
            <time>{{ $s['ends_at'] }}</time>
            <strong>{{ __('End of your day') }}</strong>
        </div>
    </li>
</ol>
