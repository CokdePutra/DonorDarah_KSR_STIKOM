<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    html, body { margin: 0; padding: 0; }
    body { width: {{ $w }}pt; height: {{ $h - 1 }}pt; position: relative; overflow: hidden; }
    .bg { position: absolute; top: 0; left: 0; width: {{ $w }}pt; height: {{ $h - 1 }}pt; }
    .t { position: absolute; white-space: nowrap; line-height: 1.2; }
</style>
</head>
<body>
    <img class="bg" src="{{ $background }}">
    @foreach ($items as $it)
        <div class="t" style="top: {{ $it['top'] }}pt; left: {{ $it['left'] }}pt; width: {{ $it['width'] }}pt; text-align: {{ $it['align'] }}; font-size: {{ $it['size'] }}pt; color: {{ $it['color'] }}; font-weight: {{ $it['bold'] ? 'bold' : 'normal' }}; font-family: '{{ $it['font'] }}';">{{ $it['text'] }}</div>
    @endforeach
</body>
</html>
