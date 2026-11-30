@props(['post', 'comment' => null])
@if (auth()->user()?->hasVerifiedEmail())
    <details class="text-xs text-muted">
        <summary class="w-fit cursor-pointer py-1">{{ __('home.report') }}</summary>
        <form method="post" action="{{ route('report.store', $post) }}" class="flex flex-wrap items-center gap-2">
            @csrf
            @if ($comment !== null)
                <input type="hidden" name="comment_id" value="{{ $comment }}">
            @endif
            <label>{{ __('board.reason') }}
                <select name="reason" required class="border border-slate-400 p-1">
                    @foreach (['spam', 'duplicate', 'off_topic', 'harassment', 'misleading', 'other'] as $reason)
                        <option value="{{ $reason }}">{{ __($reason === 'duplicate' ? 'board.duplicate_report' : 'board.'.$reason) }}</option>
                    @endforeach
                </select>
            </label>
            <button class="pagination-link">{{ __('home.report') }}</button>
        </form>
    </details>
@endif
