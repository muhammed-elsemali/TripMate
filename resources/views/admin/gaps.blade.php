@extends('admin.layout')

@section('title', 'Questions')

@section('content')
    <div class="admin-head">
        <h1>{{ __('Unanswered questions') }}</h1>
        <a href="{{ route('admin.gaps.index', $showHandled ? [] : ['handled' => 1]) }}" class="btn btn-sm btn-outline">
            {{ $showHandled ? __('Hide handled') : __('Show handled too') }}
        </a>
    </div>
    <p class="admin-muted">{{ __('Questions the assistant could not answer, most frequent first. Saved without user or IP. To answer them, add keywords in config/assistant.php or content here.') }}</p>

    <table class="admin-table">
        <thead><tr><th>{{ __('Times') }}</th><th>{{ __('Lang') }}</th><th>{{ __('Question') }}</th><th>{{ __('Last asked') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($groups as $group)
                <tr @class(['admin-handled' => $group['handled']])>
                    <td><strong>{{ $group['count'] }}</strong></td>
                    <td>{{ $group['gap']->locale }}</td>
                    <td @if ($group['gap']->locale === 'ar') dir="rtl" lang="ar" @endif>{{ $group['gap']->text }}</td>
                    <td>{{ $group['last']->format('Y-m-d H:i') }}</td>
                    <td class="admin-row-actions">
                        @unless ($group['handled'])
                            <form method="POST" action="{{ route('admin.gaps.handle', $group['gap']) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline">{{ __('Mark as handled') }}</button>
                            </form>
                        @endunless
                        <form method="POST" action="{{ route('admin.gaps.destroy', $group['gap']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger-outline">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="admin-muted">{{ __('No unanswered questions.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
