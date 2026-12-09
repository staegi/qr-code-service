<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Staegi\KeycloakBearer\KeycloakUser;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

/** Logged in with a Keycloak token of any frontend of the realm. */
function asFrontend(string $userId = 'user-1'): void
{
    test()->actingAs(new KeycloakUser($userId, 'gina@example.test', 'Gina', []), 'api')->withToken('caller-token');
}
