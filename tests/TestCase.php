<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Guard Sanctum menyimpan user di memori selama satu proses. Di tes, satu proses
     * melayani banyak "perangkat", jadi lupakan user lama setiap kali token diganti.
     */
    public function withToken(string $token, string $type = 'Bearer'): static
    {
        $this->app['auth']->forgetGuards();

        return parent::withToken($token, $type);
    }
}
