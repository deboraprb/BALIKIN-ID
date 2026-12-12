<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee(route('found.index'), false);
        $response->assertSee(route('found.create'), false);
        $response->assertSee(route('lost.create'), false);
        $response->assertSee('Barang Hilang');
        $response->assertSee('Barang Temuan');
        $response->assertSee('Barang yang saya temukan');
        $response->assertSee('<option value="found" selected>', false);
        $response->assertSee('id="report-start-form"', false);
        $response->assertDontSee('Lost Items');
        $response->assertDontSee('Found Items');
        $response->assertDontSee('SISTEM DESAIN BALIKIN');
        $response->assertDontSee('data-save-toggle', false);
    }
}
