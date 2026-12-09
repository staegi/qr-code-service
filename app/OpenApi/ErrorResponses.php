<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Shared error answers. A class of their own, because swagger-php mixes up
 * reusable responses and schemas on the same class.
 */
#[OA\Response(response: 'Unauthenticated', description: 'Missing or invalid token', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
#[OA\Response(response: 'TooManyRequests', description: 'More than 120 images per minute', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
final class ErrorResponses {}
