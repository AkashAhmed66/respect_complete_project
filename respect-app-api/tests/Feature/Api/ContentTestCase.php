<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\Fixtures;
use Tests\TestCase;

abstract class ContentTestCase extends TestCase
{
    use DatabaseTransactions;
    use Fixtures {
        bearer as private tokenFor;
    }

    /** The test app instance is reused, so the auth guard would keep serving the previous request's user. */
    protected function bearer($user): array
    {
        $this->app['auth']->forgetGuards();

        return $this->tokenFor($user);
    }
}
