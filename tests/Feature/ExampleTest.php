<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_homepage_is_public(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Build a network your business can grow on.');
    }
}
