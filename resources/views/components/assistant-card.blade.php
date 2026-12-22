{{--
    One card under an assistant answer. $card['type']: place, hub, route, phrase, plan, link.
    All values come from our database / RoutePlanner (see RuleBasedAssistant) and are escaped by {{ }}.
--}}
@props(['card'])

@switch($card['type'] ?? '')
    @case('place')
        <article class="a-card a-place">
            <div class="a-place-media"><x-place-media :slug="$card['slug']" :name="$card['name']" :category="\App\Enums\Category::from($card['category'])" :seed="crc32($card['slug']) % 97" size="sm" />
                <span class="badge badge-on-media"><x-icon :name="\App\Enums\Category::from($card['category'])->icon()" class="icon icon-xs" /> {{ $card['category_label'] }}</span>
            </div>
            <div class="a-card-body">
                <h3><a href="{{ $card['url'] }}">{{ $card['name'] }}</a></h3>
                <p class="a-muted"><span lang="tr" dir="ltr">{{ $card['name_tr'] }}</span> · {{ $card['district'] }}</p>
                <p>{{ $card['summary'] }}</p>
                @if (! empty($card['tip']))
                    <p class="a-tip"><x-icon name="bulb" class="icon icon-xs" /> {{ $card['tip'] }}</p>
                @endif
                <ul class="meta-chips">
                    <li><x-icon name="wallet" class="icon icon-xs" /> {{ $card['price'] }} <small>{{ __('approx.') }}</small></li>
                    <li><x-icon name="clock" class="icon icon-xs" /> {{ $card['visit'] }}</li>
                </ul>
                <div class="a-actions">
                    <a href="{{ $card['url'] }}" class="btn btn-sm btn-outline">{{ __('Open') }}</a>
                    <a href="{{ $card['driver_url'] }}" class="btn btn-sm btn-ghost"><x-icon name="car" class="icon icon-xs" /> {{ __('Show the driver card') }}</a>
                </div>
            </div>
        </article>
        @break

    @case('hub')
        <article class="a-card">
            <div class="a-card-body">
                <h3>{{ $card['name'] }} <small class="a-muted" lang="tr" dir="ltr">{{ $card['name_tr'] }}</small></h3>
                @if ($card['lines'])
                    <p class="a-lines">@foreach ($card['lines'] as $line)<span class="badge">{{ $line }}</span>@endforeach</p>
                @endif
                <div class="a-actions">
                    <a href="{{ $card['driver_url'] }}" class="btn btn-sm btn-outline"><x-icon name="car" class="icon icon-xs" /> {{ __('Show the driver card') }}</a>
                    <a href="{{ $card['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-ghost"><x-icon name="map" class="icon icon-xs" /> {{ __('Open in Google Maps') }}</a>
                </div>
            </div>
        </article>
        @break

    @case('route')
        <article class="a-card a-route">
            <div class="a-card-body">
                <h3>{{ $card['from'] }} → {{ $card['to'] }}</h3>
                <p class="a-muted">{{ $card['preference'] }}</p>
                <dl class="a-facts">
                    <div><dt>{{ __('Time') }}</dt><dd>{{ $card['minutes'] }}</dd></div>
                    <div><dt>{{ __('Walking') }}</dt><dd>{{ $card['walking'] }}</dd></div>
                    <div><dt>{{ __('Changes') }}</dt><dd>{{ $card['transfers'] }}</dd></div>
                    <div><dt>{{ __('Transport cost') }}</dt><dd>{{ $card['price'] }}</dd></div>
                </dl>
                <ul class="legs">
                    @foreach ($card['legs'] as $leg)
                        <li @class(['leg', 'leg-walk' => $leg['walk']])>
                            <span class="leg-icon"><x-icon :name="$leg['icon']" class="icon icon-sm" /></span>
                            <span class="leg-text"><strong>{{ $leg['title'] }}</strong><span>{{ $leg['from'] }} → {{ $leg['to'] }}</span></span>
                            <span class="leg-min">{{ $leg['minutes'] }}</span>
                        </li>
                    @endforeach
                </ul>
                @if ($card['needs_check'])
                    <p class="note note-warning"><x-icon name="warning" class="icon icon-sm" /> {{ __('Check the timetable before you go: this plan uses a ferry, boat or bus whose times we could not confirm.') }}</p>
                @endif
                <p class="a-muted"><x-icon name="info" class="icon icon-xs" /> {{ __('Times are approximate, without waiting time.') }}</p>
                <div class="a-actions">
                    <a href="{{ $card['driver_url'] }}" class="btn btn-sm btn-outline"><x-icon name="car" class="icon icon-xs" /> {{ __('Show the driver card') }}</a>
                </div>
            </div>
        </article>
        @break

    @case('phrase')
        <article class="a-card phrase-card">
            <p class="phrase-tr" lang="tr" dir="ltr">{{ $card['tr'] }}</p>
            <p class="phrase-meaning">{{ $card['meaning'] }}</p>
            <p class="phrase-pron"><span class="phrase-pron-label">{{ __('Say it (approx.):') }}</span> {{ $card['pronunciation'] }}</p>
            <div class="phrase-actions">
                <button type="button" class="btn btn-sm btn-outline" data-speak="{{ $card['tr'] }}" data-rate="1" hidden>
                    <x-icon name="speaker" class="icon icon-xs" /> {{ __('Listen') }}
                </button>
                <button type="button" class="btn btn-sm btn-ghost" data-speak="{{ $card['tr'] }}" data-rate="0.7" hidden>
                    <x-icon name="speaker" class="icon icon-xs" /> {{ __('Slow') }}
                </button>
                <a href="{{ $card['show_url'] }}" class="btn btn-sm btn-ghost"><x-icon name="sparkles" class="icon icon-xs" /> {{ __('Show') }}</a>
            </div>
        </article>
        @break

    @case('plan')
        <a href="{{ $card['url'] }}" class="btn btn-primary a-plan-btn"><x-icon name="calendar" class="icon icon-sm" /> {{ $card['label'] }}</a>
        @break

    @case('link')
        <a href="{{ $card['url'] }}" class="btn btn-outline a-plan-btn"><x-icon :name="$card['icon'] ?? 'chevron'" class="icon icon-sm" /> {{ $card['label'] }}</a>
        @break
@endswitch
