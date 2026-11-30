@props(['post', 'parent' => null])
<form method="post" action="{{ route('comment.store', $post) }}" class="mt-2 max-w-md">
    @csrf
    @if ($parent !== null)
        <input type="hidden" name="parent_id" value="{{ $parent }}">
    @endif
    <label class="block text-xs">
        {{ __('board.comment') }}
        <textarea name="body" dir="auto" required maxlength="5000" rows="3" class="mt-1 block w-full border border-slate-400 px-2 py-1 text-sm">{{ (string) old('parent_id') === (string) $parent ? old('body') : '' }}</textarea>
    </label>
    @if ((string) old('parent_id') === (string) $parent)
        @error('body')<p class="text-xs text-red-700">{{ $message }}</p>@enderror
    @endif
    <button class="pagination-link mt-1 text-xs">{{ __('board.publish') }}</button>
</form>
