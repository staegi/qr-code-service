<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\LabelLayout;
use App\Enums\LabelOutput;
use App\Support\Labels\Label;
use App\Support\Labels\LabelFile;
use App\Support\Labels\LabelFormat;
use App\Support\Labels\LabelFormats;
use App\Support\Labels\PdfLabelWriter;
use App\Support\Labels\TextLine;
use App\Support\Labels\ZplLabelWriter;
use App\Support\LinkRules;
use Closure;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[OA\Post(
    path: '/api/v1/labels',
    summary: 'Print labels',
    description: 'QR codes with a few lines of text in a format of GET /api/v1/label-formats: a PDF of A4 sheets or ZPL for a Zebra printer. One call counts once against the rate limit, however many labels it carries.',
    security: [['keycloak' => []]],
    tags: ['Labels'],
    requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
        required: ['format', 'labels'],
        properties: [
            new OA\Property(property: 'format', type: 'string', example: 'a4-45x45'),
            new OA\Property(property: 'skip', type: 'integer', minimum: 0, description: 'PDF only: places already used on the first sheet.'),
            new OA\Property(property: 'labels', type: 'array', minItems: 1, maxItems: self::MAX_LABELS, items: new OA\Items(
                required: ['url'],
                properties: [
                    new OA\Property(property: 'url', type: 'string', format: 'uri', maxLength: LinkRules::MAX_LENGTH),
                    new OA\Property(property: 'top', description: 'Square layout: the line above the code.', ref: '#/components/schemas/LabelLine'),
                    new OA\Property(property: 'bottom', description: 'Square layout: up to two lines below the code.', type: 'array', items: new OA\Items(ref: '#/components/schemas/LabelLine')),
                    new OA\Property(property: 'edge', description: 'Square layout: the line along the left edge.', ref: '#/components/schemas/LabelLine'),
                    new OA\Property(property: 'lines', description: 'Beside layout: up to three lines right of the code.', type: 'array', items: new OA\Items(ref: '#/components/schemas/LabelLine')),
                ],
            )),
        ],
    )),
    responses: [
        new OA\Response(response: Response::HTTP_OK, description: 'The labels', content: [
            new OA\MediaType(mediaType: 'application/pdf'),
            new OA\MediaType(mediaType: 'text/plain'),
        ]),
        new OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Unknown format, a field the layout does not have, too many lines or labels, or a foreign host; errors name the field path such as labels.3.url', content: new OA\JsonContent(ref: '#/components/schemas/Problem')),
        new OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/TooManyRequests'),
    ],
)]
#[OA\Schema(
    schema: 'LabelLine',
    description: 'One line as parts, so a part can stand out. At most 60 characters per line.',
    type: 'array',
    items: new OA\Items(required: ['text'], properties: [
        new OA\Property(property: 'text', type: 'string'),
        new OA\Property(property: 'strong', type: 'boolean'),
    ]),
)]
class PrintLabelsAction
{
    use AsAction;

    public const MAX_LABELS = 500;

    /** Counted in characters, so „Müller“ is six. */
    public const MAX_LINE_LENGTH = 60;

    /** Enough to stress a few words of a line, and a bound for the request. */
    private const MAX_PARTS = 10;

    private const MAX_BOTTOM_LINES = 2;

    private const MAX_BESIDE_LINES = 3;

    public function __construct(
        private readonly LabelFormats $formats,
        private readonly LinkRules $linkRules,
        private readonly PdfLabelWriter $pdf,
        private readonly ZplLabelWriter $zpl,
    ) {}

    /** @return array<string, list<mixed>> */
    public function rules(ActionRequest $request): array
    {
        $rules = [
            'format' => ['required', 'string', Rule::in($this->formats->ids())],
            'labels' => ['required', 'list', 'min:1', 'max:'.self::MAX_LABELS],
            'labels.*' => ['array:url,top,bottom,edge,lines'],
            'labels.*.url' => $this->linkRules->rules(),
        ];

        // The rest depends on the format; an unknown one already fails above.
        $format = $this->format($request->input('format'));
        if ($format === null) {
            return $rules;
        }

        $rules['skip'] = $format->output === LabelOutput::Pdf
            ? ['sometimes', 'integer', 'between:0,'.($format->perPage() - 1)]
            : ['prohibited'];

        return [...$rules, ...match ($format->layout) {
            LabelLayout::Square => [
                ...$this->line('labels.*.top'),
                ...$this->lines('labels.*.bottom', self::MAX_BOTTOM_LINES),
                ...$this->line('labels.*.edge'),
                'labels.*.lines' => ['prohibited'],
            ],
            LabelLayout::Beside => [
                'labels.*.top' => ['prohibited'],
                'labels.*.bottom' => ['prohibited'],
                'labels.*.edge' => ['prohibited'],
                ...$this->lines('labels.*.lines', self::MAX_BESIDE_LINES),
            ],
        }];
    }

    /** @param  list<Label>  $labels */
    public function handle(LabelFormat $format, array $labels, int $skip = 0): LabelFile
    {
        return match ($format->output) {
            LabelOutput::Pdf => $this->pdf->write($format, $labels, $skip),
            LabelOutput::Zpl => $this->zpl->write($format, $labels),
        };
    }

    public function asController(ActionRequest $request): HttpResponse
    {
        $format = $this->format($request->input('format'));
        if ($format === null) {
            // Validation lets no unknown format through.
            abort(Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $input = $request->validated('labels');
        $labels = array_map(fn (mixed $label): Label => Label::fromInput(is_array($label) ? $label : []), is_array($input) ? array_values($input) : []);
        $file = $this->handle($format, $labels, $request->integer('skip'));

        // Labels are printed once; nothing to keep.
        return response($file->content, Response::HTTP_OK, [
            'Content-Type' => $file->mimeType,
            'Cache-Control' => 'no-store',
        ]);
    }

    private function format(mixed $id): ?LabelFormat
    {
        return is_string($id) ? $this->formats->find($id) : null;
    }

    /** @return array<string, list<mixed>> */
    private function line(string $path): array
    {
        return [
            $path => ['sometimes', 'list', 'min:1', 'max:'.self::MAX_PARTS, $this->lineLength(...)],
            "{$path}.*" => ['array:text,strong'],
            "{$path}.*.text" => ['required', 'string'],
            "{$path}.*.strong" => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function lines(string $path, int $max): array
    {
        return [
            $path => ['sometimes', 'list', 'max:'.$max],
            ...$this->line("{$path}.*"),
        ];
    }

    private function lineLength(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_array($value) && TextLine::fromInput($value)->length() > self::MAX_LINE_LENGTH) {
            $fail('validation.custom.line.too_long')->translate(['max' => self::MAX_LINE_LENGTH]);
        }
    }
}
