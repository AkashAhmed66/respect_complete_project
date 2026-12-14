<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Fixtures;
use Tests\TestCase;

abstract class ContentTestCase extends TestCase
{
    use Fixtures {
        bearer as private tokenFor;
    }
    use RefreshDatabase;

    /** The test app instance is reused, so the auth guard would keep serving the previous request's user. */
    protected function bearer($user): array
    {
        $this->app['auth']->forgetGuards();

        return $this->tokenFor($user);
    }
}
