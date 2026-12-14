<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $otherStudent;

    private User $admin;

    private Category $category;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create([
            'name' => 'AC & Ventilasi',
            'group' => 'Gedung',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'building' => 'Gedung A',
            'room' => 'Ruang A101',
            'is_active' => true,
        ]);

        $this->student = User::factory()->mahasiswa()->create([
            'name' => 'Mahasiswa Pelapor',
            'email' => 'pelapor@test.local',
            'nim' => '20260001',
        ]);

        $this->otherStudent = User::factory()->mahasiswa()->create([
            'name' => 'Mahasiswa Lain',
            'email' => 'lain@test.local',
            'nim' => '20260002',
        ]);

        $this->admin = User::factory()->admin()->create([
            'name' => 'Admin Teknisi',
            'email' => 'teknisi@test.local',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'AC ruang A101 tidak dingin sejak pagi',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'description' => 'AC menyala tetapi tidak mengeluarkan udara dingin dan ruangan terasa panas.',
            'priority' => Priority::Sedang->value,
        ], $overrides);
    }

    public function test_student_can_create_ticket_with_code_version_status_and_audit(): void
    {
        $response = $this->actingAs($this->student)
            ->post(route('tickets.store'), $this->payload());

        $ticket = Ticket::query()->firstOrFail();

        $response
            ->assertRedirect(route('tickets.show', $ticket))
            ->assertSessionHas('success');

        $this->assertMatchesRegularExpression('/^CC-\d{4}-0001$/', $ticket->code);
        $this->assertSame(1, $ticket->version);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame($this->student->id, $ticket->user_id);
        $this->assertSame($this->category->id, $ticket->category_id);
        $this->assertSame($this->location->id, $ticket->location_id);
        $this->assertNull($ticket->assignee_id);
        $this->assertSame(1, $ticket->histories()->where('action', 'created')->count());

        // SLA sedang: target selesai 72 jam sejak tiket dibuat.
        $this->assertTrue(
            $ticket->created_at->copy()->addHours(72)->equalTo($ticket->resolution_due_at),
            'Target penyelesaian harus mengikuti SLA prioritas sedang.'
        );
    }

    public function test_ticket_codes_increment_per_year(): void
    {
        $this->actingAs($this->student)->post(route('tickets.store'), $this->payload());
        $this->actingAs($this->student)->post(route('tickets.store'), $this->payload([
            'title' => 'Proyektor ruang A101 tidak menyala',
        ]));

        $codes = Ticket::query()->orderBy('id')->pluck('code')->all();

        $year = now()->year;
        $this->assertSame(["CC-{$year}-0001", "CC-{$year}-0002"], $codes);
    }

    public function test_ticket_creation_validates_required_fields(): void
    {
        $this->actingAs($this->student)
            ->post(route('tickets.store'), [])
            ->assertSessionHasErrors(['title', 'category_id', 'location_id', 'description', 'priority']);

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_ticket_creation_rejects_inactive_category_and_location(): void
    {
        $inactiveCategory = Category::create(['name' => 'Kategori Lama', 'group' => 'IT', 'is_active' => false]);
        $inactiveLocation = Location::create(['building' => 'Gedung Lama', 'room' => null, 'is_active' => false]);

        $this->actingAs($this->student)
            ->post(route('tickets.store'), $this->payload([
                'category_id' => $inactiveCategory->id,
                'location_id' => $inactiveLocation->id,
            ]))
            ->assertSessionHasErrors(['category_id', 'location_id']);

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_create_form_only_lists_active_categories_and_locations(): void
    {
        Category::create(['name' => 'Kategori Nonaktif', 'group' => 'IT', 'is_active' => false]);
        Location::create(['building' => 'Gedung Nonaktif', 'room' => 'Ruang X', 'is_active' => false]);

        $this->actingAs($this->student)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertSee('AC &amp; Ventilasi', false)
            ->assertSee('Gedung A - Ruang A101')
            ->assertDontSee('Kategori Nonaktif')
            ->assertDontSee('Gedung Nonaktif');
    }

    public function test_student_can_upload_three_private_attachments(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->actingAs($this->student)->post(route('tickets.store'), $this->payload([
            'photos' => [
                UploadedFile::fake()->create('foto-ac.jpg', 512, 'image/jpeg'),
                UploadedFile::fake()->create('denah-ruang.png', 512, 'image/png'),
                UploadedFile::fake()->create('berita-acara.pdf', 512, 'application/pdf'),
            ],
        ]));

        $ticket = Ticket::query()->with('attachments')->firstOrFail();

        $response->assertRedirect(route('tickets.show', $ticket));
        $this->assertCount(3, $ticket->attachments);

        foreach ($ticket->attachments as $attachment) {
            $this->assertStringStartsWith("tickets/{$ticket->id}/", $attachment->file_path);
            Storage::disk('local')->assertExists($attachment->file_path);
        }

        $this->assertSame(
            ['image/jpeg', 'image/png', 'application/pdf'],
            $ticket->attachments->pluck('mime_type')->all()
        );

        // Lampiran tidak boleh berada di disk publik.
        Storage::disk('public')->assertMissing($ticket->attachments->first()->file_path);
    }

    public function test_owner_can_download_attachment_but_other_student_cannot(): void
    {
        Storage::fake('local');

        $this->actingAs($this->student)->post(route('tickets.store'), $this->payload([
            'photos' => [UploadedFile::fake()->create('bukti.pdf', 128, 'application/pdf')],
        ]));

        $ticket = Ticket::query()->with('attachments')->firstOrFail();
        $attachment = $ticket->attachments->firstOrFail();

        $this->actingAs($this->student)
            ->get(route('attachments.download', [$ticket, $attachment]))
            ->assertOk()
            ->assertDownload('bukti.pdf');

        $this->actingAs($this->otherStudent)
            ->get(route('attachments.download', [$ticket, $attachment]))
            ->assertForbidden();
    }

    public function test_ticket_creation_rejects_more_than_three_attachments(): void
    {
        Storage::fake('local');

        $photos = collect(range(1, 4))
            ->map(fn (int $i) => UploadedFile::fake()->create("foto-{$i}.jpg", 100, 'image/jpeg'))
            ->all();

        $this->actingAs($this->student)
            ->post(route('tickets.store'), $this->payload(['photos' => $photos]))
            ->assertSessionHasErrors('photos');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_ticket_creation_rejects_attachment_larger_than_two_megabytes(): void
    {
        Storage::fake('local');

        $this->actingAs($this->student)
            ->post(route('tickets.store'), $this->payload([
                'photos' => [UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_ticket_creation_rejects_unsupported_attachment_type(): void
    {
        Storage::fake('local');

        $this->actingAs($this->student)
            ->post(route('tickets.store'), $this->payload([
                'photos' => [UploadedFile::fake()->create('catatan.txt', 10, 'text/plain')],
            ]))
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, Ticket::query()->count());
    }

    public function test_student_list_only_shows_own_tickets_and_supports_filters(): void
    {
        $own = app(TicketService::class)->create($this->student, $this->payload());
        $other = app(TicketService::class)->create($this->otherStudent, $this->payload([
            'title' => 'Internet gedung B mati total',
        ]));

        $this->actingAs($this->student)
            ->get(route('tickets.index'))
            ->assertOk()
            ->assertSee($own->code)
            ->assertDontSee($other->code)
            ->assertDontSee('Internet gedung B mati total');

        $own->forceFill(['status' => TicketStatus::InProgress->value])->save();

        $this->actingAs($this->student)
            ->get(route('tickets.index', ['status' => 'open']))
            ->assertOk()
            ->assertDontSee($own->code);

        $this->actingAs($this->student)
            ->get(route('tickets.index', ['q' => 'AC ruang']))
            ->assertOk()
            ->assertSee($own->code);
    }

    public function test_admin_ticket_queue_lists_all_tickets_and_detail_is_viewable(): void
    {
        $ticket = app(TicketService::class)->create($this->student, $this->payload());

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee($ticket->code)
            ->assertSee('Mahasiswa Pelapor');

        $this->actingAs($this->admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->code)
            ->assertSee('Aksi tiket')
            ->assertSee('Target selesai');
    }

    public function test_student_ticket_detail_shows_version_sla_and_history(): void
    {
        $ticket = app(TicketService::class)->create($this->student, $this->payload());

        $this->actingAs($this->student)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($ticket->code)
            ->assertSee('Versi')
            ->assertSee('v'.$ticket->version)
            ->assertSee('Target selesai')
            ->assertSee('Tiket dibuat.')
            ->assertSee($ticket->category->name)
            ->assertSee($ticket->location->label());
    }

    public function test_student_cannot_view_another_students_ticket(): void
    {
        $ticket = app(TicketService::class)->create($this->otherStudent, $this->payload());

        $this->actingAs($this->student)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_admin_cannot_create_student_tickets(): void
    {
        $this->actingAs($this->admin)
            ->get(route('tickets.create'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('tickets.store'), $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Ticket::query()->count());
    }
}
