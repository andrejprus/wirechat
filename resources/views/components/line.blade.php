@props(['value'])

<span {{ $attributes->class(['wc-cut', 'wc-cut-long' => mb_strlen((string) $value) > 18, 'wc-cut-time' => preg_match('/^(?=.*\d[:.]\d\d).{19,32}$/u', (string) $value)]) }} title="{{ $value }}"><span>{{ $value }}</span></span>
