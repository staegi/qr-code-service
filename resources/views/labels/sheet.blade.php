{{-- A4 sheets of labels for Gotenberg. Measures in mm, as on the label sheets. --}}
@php
    $square = $format->layout === \App\Enums\LabelLayout::Square;
    // Square labels keep a third of their edge for the text; beside the code, the
    // text keeps more than half of the width.
    $codeSize = $square
        ? min($format->width, $format->height) * 2 / 3
        : min($format->height - 3, $format->width * \App\Support\Labels\LabelFormat::MAX_CODE_SHARE);
    // Small labels get small text, as in the Warehouse+ admin.
    $fontSize = $format->height < 30 ? 2.2 : 2.8;
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, 'Liberation Sans', Helvetica, sans-serif; color: #000; }
    .page {
        width: 210mm; height: 297mm; padding-top: {{ $format->top }}mm; overflow: hidden;
        display: grid; justify-content: center; align-content: start;
        grid-template-columns: repeat({{ $format->columns }}, {{ $format->width }}mm);
        grid-auto-rows: {{ $format->height }}mm;
        column-gap: {{ $format->gapX }}mm; row-gap: {{ $format->gapY }}mm;
        break-after: page;
    }
    .page:last-child { break-after: auto; }
    .label { position: relative; overflow: hidden; background: #fff; }
    .framed { border: 0.3mm solid #000; border-radius: 2.4mm; }
    .code { width: {{ $codeSize }}mm; height: {{ $codeSize }}mm; flex-shrink: 0; display: block; }
    .line { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.2; max-width: 100%; }
    .strong { font-size: 1.5em; font-weight: 800; }
    .square { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 0 4mm; }
    .square .top { font-size: 2.6mm; font-weight: 600; }
    .square .bottom { font-size: 2.4mm; text-align: center; }
    .square .edge {
        position: absolute; left: 1mm; top: 50%; font-size: 2.6mm; font-weight: 600; white-space: nowrap;
        transform: translate(-35%, -50%) rotate(-90deg);
    }
    .beside { display: flex; flex-direction: row; align-items: center; gap: 1.5mm; padding: 1.5mm; }
    .beside .text { min-width: 0; font-size: {{ $fontSize }}mm; }
    .beside .text .line:first-child { font-weight: 600; }
</style>
</head>
<body>
@foreach ($pages as $cells)
<div class="page">
@foreach ($cells as $cell)
@if ($cell === null)
<div class="label"></div>
@else
<div @class(['label', 'framed' => $format->framed, 'square' => $square, 'beside' => ! $square])>
@if ($square)
@if ($cell['label']->edge)
<span class="edge">@foreach ($cell['label']->edge->parts as $part)<span @class(['strong' => $part->strong])>{{ $part->text }}</span>@endforeach</span>
@endif
@if ($cell['label']->top)
<div class="line top">@foreach ($cell['label']->top->parts as $part)<span @class(['strong' => $part->strong])>{{ $part->text }}</span>@endforeach</div>
@endif
<img class="code" src="{{ $cell['code'] }}" alt="">
@foreach ($cell['label']->bottom as $line)
<div class="line bottom">@foreach ($line->parts as $part)<span @class(['strong' => $part->strong])>{{ $part->text }}</span>@endforeach</div>
@endforeach
@else
<img class="code" src="{{ $cell['code'] }}" alt="">
<div class="text">
@foreach ($cell['label']->lines as $line)
<div class="line">@foreach ($line->parts as $part)<span @class(['strong' => $part->strong])>{{ $part->text }}</span>@endforeach</div>
@endforeach
</div>
@endif
</div>
@endif
@endforeach
</div>
@endforeach
</body>
</html>
