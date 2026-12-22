{{-- One route option (airport pages and /route). $option = ['route' => Route, 'preferences' => [...], 'recommended' => bool]; $luggage = bool --}}
@php
    use App\Support\Duration;
    use App\Support\Fare;
    $route = $option['route'];
    $airportBus = collect($route->legs)->contains(fn ($leg) => str_starts_with((string) $leg->line, 'Hava'));
@endphp
<article @class(['card', 'airport-option', 'is-recommended' => $option['recommended']])>
    <p class="airport-option-tags">
        @foreach ($option['preferences'] as $preference)
            <span class="badge">{{ $preference->label() }}</span>
        @endforeach
        @if ($option['recommended'])
            <span class="badge badge-accent">{{ $luggage ? __('Best with heavy luggage') : __('Our suggestion') }}</span>
        @endif
    </p>
    <dl class="a-facts">
        <div><dt>{{ __('Time') }}</dt><dd>{{ Duration::format($route->totalMinutes) }} <small>{{ __('approx.') }}</small></dd></div>
        <div><dt>{{ __('Changes') }}</dt><dd>{{ $route->transfers }}</dd></div>
        <div><dt>{{ __('Walking') }}</dt><dd>{{ Duration::format($route->walkingMinutes) }}</dd></div>
        <div><dt>{{ __('Fare units') }}</dt><dd>{{ rtrim(rtrim(number_format($route->fareUnits, 1), '0'), '.') }}</dd></div>
    </dl>
    <ul class="legs">
        @foreach ($route->legs as $leg)
            <li @class(['leg', 'leg-walk' => $leg->isWalk()])>
                <span class="leg-icon"><x-icon :name="$leg->mode->icon()" class="icon icon-sm" /></span>
                <span class="leg-text">
                    <strong>{{ $leg->title() }}</strong>
                    <span>{{ $leg->from() }} → {{ $leg->to() }}</span>
                    @if ($leg->needsCheck)
                        <span class="leg-check"><x-icon name="warning" class="icon icon-xs" /> {{ __('Check the timetable before you go') }}</span>
                    @endif
                </span>
                <span class="leg-min">{{ Duration::format($leg->minutes) }}</span>
            </li>
        @endforeach
    </ul>
    @if ($route->needsCheck())
        <p class="note note-warning"><x-icon name="warning" class="icon icon-sm" /> {{ __('Check the timetable before you go: this way uses a line whose times we could not confirm from an official source.') }}</p>
    @endif
    @if ($airportBus)
        <p class="a-muted"><x-icon name="wallet" class="icon icon-xs" /> {{ __('Airport buses (Havaist, Havabüs) sell their own ticket, which costs more than a normal ride. We do not show its price: check it before you travel.') }}</p>
    @endif
</article>
