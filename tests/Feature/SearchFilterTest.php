<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchFilterTest extends TestCase
{
    use RefreshDatabase;

    private function makeReport(User $user, Category $category, ReportType $type, array $attributes = []): Report
    {
        $report = new Report;
        $report->user_id = $user->id;
        $report->category_id = $category->id;
        $report->type = $type;
        $report->title = $attributes['title'];
        $report->description = $attributes['description'] ?? 'Deskripsi umum barang.';
        $report->color = $attributes['color'] ?? null;
        $report->location_area = $attributes['location_area'] ?? 'Kampus Utama';
        $report->event_at = $attributes['event_at'] ?? now();
        $report->status = $attributes['status'] ?? ReportStatus::PUBLISHED;
        $report->published_at = now();
        $report->save();

        return $report;
    }

    public function test_report_forms_include_color_and_additional_info_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('lost.create'))
            ->assertOk()
            ->assertSee('name="color"', false)
            ->assertSee('Warna Barang')
            ->assertSee('name="additional_info"', false)
            ->assertSee('Informasi Tambahan');

        $this->actingAs($user)
            ->get(route('found.create'))
            ->assertOk()
            ->assertSee('name="color"', false)
            ->assertSee('Warna Barang');
    }

    public function test_color_and_additional_info_are_saved_and_shown_on_detail_pages(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $this->actingAs($user)->post(route('lost.store'), [
            'title' => 'Ransel Kuliah',
            'category_id' => $category->id,
            'description' => 'Ransel dengan banyak kantong.',
            'color' => 'Biru Dongker',
            'additional_info' => 'Ada gantungan beruang di resleting.',
            'location_area' => 'Perpustakaan',
        ])->assertRedirectToRoute('lost.index');

        $this->actingAs($user)->post(route('found.store'), [
            'title' => 'Payung Lipat',
            'category_id' => $category->id,
            'description' => 'Payung lipat otomatis.',
            'color' => 'Hijau',
            'location_area' => 'Kantin',
        ])->assertRedirectToRoute('found.index');

        $lost = Report::query()->where('title', 'Ransel Kuliah')->firstOrFail();
        $found = Report::query()->where('title', 'Payung Lipat')->firstOrFail();

        $this->assertSame('Biru Dongker', $lost->color);
        $this->assertSame('Ada gantungan beruang di resleting.', $lost->additional_info);
        $this->assertSame('Hijau', $found->color);

        $lost->status = ReportStatus::PUBLISHED;
        $lost->published_at = now();
        $lost->save();

        $found->status = ReportStatus::PUBLISHED;
        $found->published_at = now();
        $found->save();

        $this->get(route('lost.show', $lost->id))
            ->assertOk()
            ->assertSee('Biru Dongker')
            ->assertSee('Ada gantungan beruang di resleting.');

        $this->get(route('found.show', $found->id))
            ->assertOk()
            ->assertSee('Hijau');
    }

    public function test_color_validation_rejects_values_that_are_too_long(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);

        $this->actingAs($user)->post(route('lost.store'), [
            'title' => 'Ransel',
            'category_id' => $category->id,
            'description' => 'Deskripsi.',
            'color' => str_repeat('a', 51),
            'location_area' => 'Perpustakaan',
        ])->assertSessionHasErrors('color');
    }

    public function test_search_page_filters_by_keyword_type_category_color_location_and_date(): void
    {
        $user = User::factory()->create();
        $bags = Category::query()->create(['name' => 'Tas', 'slug' => 'tas']);
        $electronics = Category::query()->create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        $this->makeReport($user, $bags, ReportType::LOST, [
            'title' => 'Tas Punggung Biru',
            'color' => 'Biru',
            'location_area' => 'Taman Kota',
            'event_at' => '2026-12-01 10:00:00',
        ]);
        $this->makeReport($user, $bags, ReportType::FOUND, [
            'title' => 'Tas Selempang Hitam',
            'color' => 'Hitam',
            'location_area' => 'Stasiun',
            'event_at' => '2026-12-05 10:00:00',
        ]);
        $this->makeReport($user, $electronics, ReportType::FOUND, [
            'title' => 'Headphone Nirkabel',
            'color' => 'Hitam',
            'location_area' => 'Kafe Sungai',
            'event_at' => '2026-12-10 10:00:00',
        ]);
        $this->makeReport($user, $electronics, ReportType::LOST, [
            'title' => 'Laptop Draft Belum Terbit',
            'color' => 'Hitam',
            'status' => ReportStatus::DRAFT,
        ]);

        $this->get(route('search.index'))
            ->assertOk()
            ->assertSee('Tas Punggung Biru')
            ->assertSee('Tas Selempang Hitam')
            ->assertSee('Headphone Nirkabel')
            ->assertDontSee('Laptop Draft Belum Terbit');

        $this->get(route('search.index', ['q' => 'selempang']))
            ->assertSee('Tas Selempang Hitam')
            ->assertDontSee('Tas Punggung Biru');

        $this->get(route('search.index', ['type' => 'lost']))
            ->assertSee('Tas Punggung Biru')
            ->assertDontSee('Headphone Nirkabel');

        $this->get(route('search.index', ['category' => $electronics->id]))
            ->assertSee('Headphone Nirkabel')
            ->assertDontSee('Tas Punggung Biru');

        $this->get(route('search.index', ['color' => 'hitam']))
            ->assertSee('Tas Selempang Hitam')
            ->assertSee('Headphone Nirkabel')
            ->assertDontSee('Tas Punggung Biru');

        $this->get(route('search.index', ['location' => 'Taman']))
            ->assertSee('Tas Punggung Biru')
            ->assertDontSee('Tas Selempang Hitam');

        $this->get(route('search.index', ['date_from' => '2026-12-04', 'date_to' => '2026-12-06']))
            ->assertSee('Tas Selempang Hitam')
            ->assertDontSee('Tas Punggung Biru')
            ->assertDontSee('Headphone Nirkabel');

        $this->get(route('search.index', ['date_from' => 'bukan-tanggal']))
            ->assertOk()
            ->assertSee('Tas Punggung Biru');
    }

    public function test_lost_and_found_index_pages_support_extended_filters(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Dompet', 'slug' => 'dompet']);

        $this->makeReport($user, $category, ReportType::LOST, ['title' => 'Dompet Cokelat Hilang', 'color' => 'Cokelat']);
        $this->makeReport($user, $category, ReportType::LOST, ['title' => 'Dompet Merah Hilang', 'color' => 'Merah']);
        $this->makeReport($user, $category, ReportType::FOUND, ['title' => 'Dompet Cokelat Temuan', 'color' => 'Cokelat']);
        $this->makeReport($user, $category, ReportType::FOUND, ['title' => 'Dompet Putih Temuan', 'color' => 'Putih']);

        $this->get(route('lost.index', ['color' => 'cokelat']))
            ->assertSee('Dompet Cokelat Hilang')
            ->assertDontSee('Dompet Merah Hilang')
            ->assertDontSee('Dompet Cokelat Temuan');

        $this->get(route('found.index', ['q' => 'putih']))
            ->assertSee('Dompet Putih Temuan')
            ->assertDontSee('Dompet Cokelat Temuan');
    }

    public function test_home_page_lists_real_reports_and_chip_filters_by_type(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create(['name' => 'Aksesori', 'slug' => 'aksesori']);

        $this->makeReport($user, $category, ReportType::LOST, ['title' => 'Kacamata Hilang Asli']);
        $this->makeReport($user, $category, ReportType::FOUND, ['title' => 'Jam Tangan Temuan Asli']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kacamata Hilang Asli')
            ->assertSee('Jam Tangan Temuan Asli')
            ->assertDontSee('Tas punggung biru di atas latar belakang netral')
            ->assertSee(route('search.index'), false);

        $this->get(route('home', ['type' => 'lost']))
            ->assertSee('Kacamata Hilang Asli')
            ->assertDontSee('Jam Tangan Temuan Asli');
    }
}
