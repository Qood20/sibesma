<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_root_route_redirects_visitors_to_first_time_setup(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('setup'));
    }
}
