<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LostItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_lost_report_form_prefills_the_item_from_the_share_modal(): void
    {
        $response = $this->get(route('lost.create', ['title' => 'Blue backpack']));

        $response->assertOk();
        $response->assertSee('value="Blue backpack"', false);
    }

    public function test_authenticated_user_can_publish_a_lost_item_report(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Bags',
            'slug' => 'bags',
        ]);

        $response = $this->actingAs($user)->post(route('lost.store'), [
            'title' => 'Blue backpack',
            'category_id' => $category->id,
            'description' => 'A blue backpack with a small patch.',
            'location_area' => 'Library',
            'private_identification_details' => 'A keychain inside the front pocket.',
        ]);

        $response->assertRedirectToRoute('lost.index');
        $response->assertSessionHas('success', 'Laporan barang hilang berhasil disimpan.');
        $this->assertDatabaseHas('reports', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'type' => 'LOST',
            'title' => 'Blue backpack',
            'status' => 'published',
            'location_area' => 'Library',
        ]);
    }

    public function test_guest_must_sign_in_to_submit_a_lost_item_report(): void
    {
        $response = $this->post(route('lost.store'));

        $response->assertRedirectToRoute('login');
    }
}
