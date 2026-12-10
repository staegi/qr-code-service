<?php

declare(strict_types=1);

namespace App\Support\Labels;

use App\Enums\LabelOutput;
use App\Enums\QrCodeFormat;
use App\Http\Integrations\Gotenberg\GotenbergConnector;
use App\Http\Integrations\Gotenberg\Requests\ConvertHtmlRequest;
use App\Support\QrCodeDrawer;
use InvalidArgumentException;

/** Lays labels out on A4 sheets and has Gotenberg turn them into a PDF. */
final readonly class PdfLabelWriter
{
    /** Pixels of the drawn code; it is an SVG, so this only sets its proportions. */
    private const CODE_PIXELS = 512;

    public function __construct(
        private QrCodeDrawer $drawer,
        private GotenbergConnector $gotenberg,
    ) {}

    /**
     * @param  list<Label>  $labels
     * @param  int  $skip  places already used on the first sheet
     */
    public function write(LabelFormat $format, array $labels, int $skip = 0): LabelFile
    {
        if ($format->output !== LabelOutput::Pdf) {
            throw new InvalidArgumentException("Label format {$format->id} is no PDF format.");
        }

        $html = $this->html($format, $labels, $skip);
        $pdf = $this->gotenberg->send(new ConvertHtmlRequest($html))->body();

        return new LabelFile($pdf, 'application/pdf');
    }

    /** @param  list<Label>  $labels */
    public function html(LabelFormat $format, array $labels, int $skip = 0): string
    {
        $cells = [
            ...array_fill(0, $skip, null),
            ...array_map(fn (Label $label): array => ['label' => $label, 'code' => $this->code($label->url)], $labels),
        ];

        return view('labels.sheet', [
            'format' => $format,
            'pages' => array_chunk($cells, $format->perPage()),
        ])->render();
    }

    private function code(string $url): string
    {
        $image = $this->drawer->draw($url, QrCodeFormat::Svg, self::CODE_PIXELS);

        return 'data:'.$image->mimeType.';base64,'.base64_encode($image->content);
    }
}
