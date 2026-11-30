@props(['value'])
<time datetime="{{ \Illuminate\Support\Carbon::parse($value, 'UTC')->toAtomString() }}"><bdi dir="ltr">{{ \App\Services\JalaliDate::format($value) }}</bdi></time>
