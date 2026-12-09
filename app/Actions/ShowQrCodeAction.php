<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\QrCodeFormat;
use App\Support\AllowedHosts;
use App\Support\QrCodeDrawer;
use App\Support\QrCodeImage;
use Closure;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Lorisleiva\Actions\ActionRequest;
use Lorisleiva\Actions\Concerns\AsAction;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[OA\Get(
    path: '/api/v1/qr-codes',
    summary: 'Draw the QR code of a link',
    description: 'Only links to the allowed hosts (QR_ALLOWED_HOSTS). Same parameters, same image, so the answer may be cached for a day.',
    security: [['keycloak' => []]],
    tags: ['QR codes'],
    parameters: [
        new OA\Parameter(name: 'url', in: 'query', required: true, description: 'Absolute link; https in production.', schema: new OA\Schema(type: 'string', format: 'uri', maxLength: 500)),
        new OA\Parameter(name: 'format', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: QrCodeFormat::class, default: 'svg')),
        new OA\Parameter(name: 'size', in: 'query', required: false, description: 'Edge length in pixels; ignored for SVG.', schema: new OA\Schema(type: 'integer', minimum: QrCodeDrawer::MIN_SIZE, maximum: QrCodeDrawer::MAX_SIZE, default: QrCodeDrawer::DEFAULT_SIZE)),
        new OA\Parameter(name: 'download', in: 'query', required: false, description: 'Adds Content-Disposition: attachment.', schema: new OA\Schema(type: 'boolean')),
    ],
    responses: [
        new OA\Response(response: Response::HTTP_OK, description: 'The image', content: [
            new OA\MediaType(mediaType: 'image/svg+xml'),
            new OA\MediaType(mediaType: 'image/png'),
        ]),
        new OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid link, host not allowed, unknown format or size out of range', content: new OA\JsonContent(ref: '#/components/schemas/Problem')),
        new OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/TooManyRequests'),
    ],
)]
class ShowQrCodeAction
{
    use AsAction;

    public const MAX_URL_LENGTH = 500;

    /** The same link always gives the same image, so browsers may keep it a day. */
    private const CACHE_SECONDS = 86400;

    public function __construct(
        private readonly QrCodeDrawer $drawer,
        private readonly AllowedHosts $allowedHosts,
    ) {}

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'url' => ['bail', 'required', 'string', 'max:'.self::MAX_URL_LENGTH, 'url:'.implode(',', $this->schemes()), $this->allowedHost(...)],
            'format' => ['sometimes', Rule::enum(QrCodeFormat::class)],
            'size' => ['sometimes', 'integer', 'between:'.QrCodeDrawer::MIN_SIZE.','.QrCodeDrawer::MAX_SIZE],
            'download' => ['sometimes', 'boolean'],
        ];
    }

    public function handle(string $url, QrCodeFormat $format, int $size): QrCodeImage
    {
        return $this->drawer->draw($url, $format, $size);
    }

    public function asController(ActionRequest $request): HttpResponse
    {
        $url = $request->string('url')->value();
        $image = $this->handle(
            $url,
            $request->enum('format', QrCodeFormat::class) ?? QrCodeFormat::Svg,
            $request->integer('size', QrCodeDrawer::DEFAULT_SIZE),
        );

        $headers = [
            'Content-Type' => $image->mimeType,
            'Cache-Control' => 'private, max-age='.self::CACHE_SECONDS,
        ];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="'.self::fileName($url, $image).'"';
        }

        return response($image->content, Response::HTTP_OK, $headers);
    }

    /**
     * http only outside production, where links point to local ports.
     *
     * @return list<string>
     */
    private function schemes(): array
    {
        return app()->isProduction() ? ['https'] : ['https', 'http'];
    }

    private function allowedHost(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->allowedHosts->allows($value)) {
            $fail('validation.custom.url.host_not_allowed')->translate();
        }
    }

    /** "qr-01jbq7….svg" from the last part of the link. */
    private static function fileName(string $url, QrCodeImage $image): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $last = is_string($path) ? Str::afterLast(rtrim($path, '/'), '/') : '';
        $slug = Str::slug($last) ?: 'link';

        return "qr-{$slug}.{$image->fileExtension}";
    }
}
