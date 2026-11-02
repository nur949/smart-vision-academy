<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('My notes') }} | {{ setting('site_name', 'Smart Vision Academy') }}</title><meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
<style>body{font-family:"Bornomala",Georgia,serif;color:#1d1d1f;background:#fff;margin:0;padding:24px;line-height:1.55}.w{max-width:820px;margin:0 auto}h1{font-size:24px;margin:0 0 4px}h2{font-size:19px;margin:28px 0 6px;padding-bottom:6px;border-bottom:2px solid #0f2a44;color:#0f2a44}h3{font-size:15px;margin:16px 0 4px}.m{color:#666;font-size:13px}table{width:100%;border-collapse:collapse}td{padding:6px 0;border-top:1px solid #e3e3e8;vertical-align:top;overflow-wrap:anywhere}td.t{width:70px;font-variant-numeric:tabular-nums;color:#0f2a44;white-space:nowrap}td p{margin:0;white-space:pre-line}.p{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px}.p button,.p a{font:inherit;font-size:15px;min-height:44px;padding:0 16px;border:1px solid #0f2a44;border-radius:6px;background:#fff;color:#0f2a44;display:inline-flex;align-items:center;text-decoration:none;cursor:pointer}.p button{background:#0f2a44;color:#fff}@media print{body{padding:0}.p{display:none}h2{break-after:avoid}tr{break-inside:avoid}}</style></head>
<body><div class="w">
<p class="p"><button id="pr">{{ __('Print / Save as PDF') }}</button><a href="{{ route('student.notes') }}">{{ __('Back to my notes') }}</a></p><script nonce="{{ $cspNonce ?? '' }}">document.getElementById("pr").addEventListener("click",function(){window.print();});</script>
<h1>{{ __('My notes') }}</h1>
<p class="m">{{ auth()->user()->name }} · {{ local_date(now(), 'd M Y, h:i A') }} · {{ __(':n notes and bookmarks', ['n' => num($total)]) }}@if ($q !== '') · {{ __('Search: :q', ['q' => $q]) }}@endif</p>
@forelse ($grouped as $courseTitle => $lessons)
<h2>{{ $courseTitle }}</h2>
@foreach ($lessons as $lessonNotes)
@php $l = $lessonNotes->first()->lesson; @endphp
<h3>{{ $l->title }}@if ($l->module) <span class="m">· {{ $l->module->title }}</span>@endif</h3>
<table>@foreach ($lessonNotes as $n)<tr><td class="t">{{ $n->timeLabel() ? num($n->timeLabel()) : '-' }}</td><td><p>{{ $n->body ?: __('Bookmark') }}</p></td></tr>@endforeach</table>
@endforeach
@empty
<p class="m">{{ __('No notes yet') }}</p>
@endforelse
</div></body></html>
