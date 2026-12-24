<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationScreenTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_create_order_screen_loads_successfully(): void
    {
        $this->get(route('orders.create'))
            ->assertOk()
            ->assertViewIs('orders.create');
    }

    public function test_order_history_screen_loads_successfully(): void
    {
        $this->get(route('orders.history'))
            ->assertOk()
            ->assertViewIs('orders.history');
    }

    public function test_inventory_screen_loads_successfully(): void
    {
        $this->get(route('inventory.index'))
            ->assertOk()
            ->assertViewIs('inventory.index');
    }

    public function test_unknown_page_returns_not_found(): void
    {
        $this->get('/unknown-page')
            ->assertNotFound();
    }
}