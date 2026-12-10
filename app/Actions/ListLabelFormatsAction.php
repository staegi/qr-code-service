<?php

declare(strict_types=1);

namespace App\Actions;

use App\Support\Labels\LabelFormat;
use App\Support\Labels\LabelFormats;
use Illuminate\Http\JsonResponse;
use Lorisleiva\Actions\Concerns\AsAction;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[OA\Get(
    path: '/api/v1/label-formats',
    summary: 'List the label formats',
    description: 'The formats of this operator, so every frontend offers the same list. PDF formats are A4 sheets, ZPL formats one label of a Zebra printer.',
    security: [['keycloak' => []]],
    tags: ['Labels'],
    responses: [
        new OA\Response(response: Response::HTTP_OK, description: 'The formats', content: new OA\JsonContent(properties: [
            new OA\Property(property: 'data', type: 'array', items: new OA\Items(properties: [
                new OA\Property(property: 'id', type: 'string', example: 'a4-45x45'),
                new OA\Property(property: 'output', type: 'string', enum: ['pdf', 'zpl']),
                new OA\Property(property: 'layout', type: 'string', enum: ['square', 'beside']),
                new OA\Property(property: 'width_mm', type: 'number', example: 45),
                new OA\Property(property: 'height_mm', type: 'number', example: 45),
                new OA\Property(property: 'per_page', type: 'integer', example: 24),
            ])),
        ])),
        new OA\Response(response: Response::HTTP_UNAUTHORIZED, ref: '#/components/responses/Unauthenticated'),
        new OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, ref: '#/components/responses/TooManyRequests'),
    ],
)]
class ListLabelFormatsAction
{
    use AsAction;

    public function __construct(private readonly LabelFormats $formats) {}

    /** @return list<LabelFormat> */
    public function handle(): array
    {
        return $this->formats->all();
    }

    public function asController(): JsonResponse
    {
        return response()->json(['data' => array_map(fn (LabelFormat $format): array => $format->toArray(), $this->handle())]);
    }
}
