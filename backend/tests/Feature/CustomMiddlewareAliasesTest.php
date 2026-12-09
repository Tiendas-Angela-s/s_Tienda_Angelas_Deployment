<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureActiveOperationalSession;
use App\Http\Middleware\EnsurePermission;
use Tests\TestCase;

class CustomMiddlewareAliasesTest extends TestCase
{
    public function test_custom_api_middleware_aliases_are_registered(): void
    {
        $aliases = app('router')->getMiddleware();

        $this->assertSame(EnsureActiveOperationalSession::class, $aliases['sesion.operativa']);
        $this->assertSame(EnsurePermission::class, $aliases['permiso']);
    }
}
