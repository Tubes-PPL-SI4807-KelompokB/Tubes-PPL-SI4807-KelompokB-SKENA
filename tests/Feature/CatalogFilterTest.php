<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CatalogFilterTest – FR-25
 */
class CatalogFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_shows_price_and_rating_filter_controls(): void
    {
        $this->get(route('home', ['harga_min' => 30000, 'rating_min' => 4]))
            ->assertOk()
            ->assertSee('type="number" name="harga_min" value="30000"', false)
            ->assertSee('name="harga_max"', false)
            ->assertSee('<option value="4" selected', false);
    }
}
