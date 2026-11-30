@props(['text'])

@php
    $parts = preg_split('~(https?://[^\s<>"\p{Cf}]+)~iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $fragments = [];

    foreach ($parts as $index => $part) {
        if ($index % 2 === 0) {
            $fragments[] = e($part);
            continue;
        }

        $url = preg_replace('/[.,!?;:،؛؟۔…\x{27}»”’]+$/u', '', $part);
        while (str_ends_with($url, ')') && substr_count($url, ')') > substr_count($url, '(')) {
            $url = rtrim(substr($url, 0, -1), '.,!?;:');
        }

        if (! parse_url($url, PHP_URL_HOST)) {
            $fragments[] = e($part);
            continue;
        }

        $escapedUrl = e($url);
        $fragments[] = '<a href="'.$escapedUrl.'" rel="ugc nofollow" class="text-brand-hover underline underline-offset-2"><bdi dir="ltr">'.$escapedUrl.'</bdi></a>'
            .e(substr($part, strlen($url)));
    }
@endphp

<p dir="auto" {{ $attributes->class('whitespace-pre-wrap wrap-anywhere') }}>{!! implode('', $fragments) !!}</p>
