<?php

namespace Tests\Feature;

use App\Enums\CategoryGroup;
use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'name' => 'Admin Master Data',
            'email' => 'master@test.local',
        ]);

        $this->student = User::factory()->mahasiswa()->create([
            'name' => 'Mahasiswa Biasa',
            'email' => 'biasa@test.local',
        ]);
    }

    public function test_only_admin_can_open_category_management(): void
    {
        $this->actingAs($this->student)
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($this->student)
            ->post(route('admin.categories.store'), [
                'name' => 'Kategori Baru',
                'group' => CategoryGroup::IT->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kategori Fasilitas');
    }

    public function test_admin_can_create_update_and_deactivate_category(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Lift & Eskalator',
                'group' => CategoryGroup::Gedung->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $category = Category::query()->where('name', 'Lift & Eskalator')->firstOrFail();
        $this->assertTrue($category->is_active);
        $this->assertSame(CategoryGroup::Gedung, $category->group);

        $this->actingAs($this->admin)
            ->put(route('admin.categories.update', $category), [
                'name' => 'Lift, Eskalator & Tangga',
                'group' => CategoryGroup::IT->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $category->refresh();
        $this->assertSame('Lift, Eskalator & Tangga', $category->name);
        $this->assertSame(CategoryGroup::IT, $category->group);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.toggle', $category))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertFalse($category->fresh()->is_active);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.toggle', $category))
            ->assertRedirect();

        $this->assertTrue($category->fresh()->is_active);
    }

    public function test_category_validation_rejects_duplicate_and_invalid_group(): void
    {
        Category::create(['name' => 'Jaringan & Internet', 'group' => 'IT', 'is_active' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Jaringan & Internet',
                'group' => 'Lainnya',
            ])
            ->assertSessionHasErrors(['name', 'group']);

        $this->assertSame(1, Category::query()->count());
    }

    public function test_only_admin_can_open_location_management(): void
    {
        $this->actingAs($this->student)
            ->get(route('admin.locations.index'))
            ->assertForbidden();

        $this->actingAs($this->student)
            ->post(route('admin.locations.store'), [
                'building' => 'Gedung Sisipan',
                'room' => 'Ruang 1',
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('admin.locations.index'))
            ->assertOk()
            ->assertSee('Lokasi Kampus');
    }

    public function test_admin_can_create_update_and_deactivate_location(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.locations.store'), [
                'building' => 'Gedung D',
                'room' => 'Ruang D201',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $location = Location::query()->where('building', 'Gedung D')->firstOrFail();
        $this->assertTrue($location->is_active);
        $this->assertSame('Gedung D - Ruang D201', $location->label());

        $this->actingAs($this->admin)
            ->put(route('admin.locations.update', $location), [
                'building' => 'Gedung D',
                'room' => 'Ruang D202',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('Ruang D202', $location->fresh()->room);

        $this->actingAs($this->admin)
            ->post(route('admin.locations.toggle', $location))
            ->assertRedirect();

        $this->assertFalse($location->fresh()->is_active);
    }

    public function test_location_can_be_created_without_room_and_validates_required_building(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.locations.store'), [
                'building' => 'Auditorium',
                'room' => null,
            ])
            ->assertRedirect();

        $location = Location::query()->where('building', 'Auditorium')->firstOrFail();
        $this->assertNull($location->room);
        $this->assertSame('Auditorium', $location->label());

        $this->actingAs($this->admin)
            ->post(route('admin.locations.store'), [
                'building' => '',
                'room' => null,
            ])
            ->assertSessionHasErrors('building');
    }
}
