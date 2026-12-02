<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The public home page loads without a login.
     */
    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk();
    }
}
