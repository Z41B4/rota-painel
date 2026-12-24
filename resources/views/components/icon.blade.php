@props(['name','size'=>20])
@php
$paths = [
'box'=>'m3 7 9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10M7.5 4.5l9 5v4',
'truck'=>'M2 17V5h13v12H8M15 9h4l3 4v4h-2M2 17h2 M15 17h1 M8 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0 M20 17a2 2 0 1 1-4 0 2 2 0 0 1 4 0',
'clock'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M12 7v5l3 2',
'alert'=>'M12 8v5m0 3v.2M10 4 2 18q-1 2 2 2h16q3 0 2-2L14 4q-2-3-4 0Z',
'done'=>'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0M8 12l3 3 5-6',
'chart'=>'M4 20V10M12 20V4M20 20v-7',
'plus'=>'M5 12h14M12 5v14',
'refresh'=>'M21 4v6h-6m6 0a9 9 0 1 0-1 7',
'search'=>'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0M16 16l5 5',
'next'=>'m9 6 6 6-6 6',
'back'=>'m15 6-6 6 6 6',
'close'=>'m6 6 12 12M6 18 18 6',
'arrow'=>'M3 12h18m-5-5 5 5-5 5',
'pin'=>'M19 10c0 5-7 12-7 12S5 15 5 10a7 7 0 1 1 14 0Zm-5 0a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
];
@endphp
<svg aria-hidden="true" width="{{ $size }}" height="{{ $size }}" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $paths[$name] }}"/></svg>
