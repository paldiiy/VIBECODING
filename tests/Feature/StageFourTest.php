<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\SlaStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StageFourTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $otherAdmin;

    private User $student;

    private User $otherStudent;

    private Category $category;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Jaringan & Internet', 'group' => 'IT', 'is_active' => true]);
        $this->location = Location::create(['building' => 'Gedung A', 'room' => 'Lab A201', 'is_active' => true]);

        $this->admin = $this->makeUser('Admin Satu', 'admin.satu@test.local', Role::Admin, null);
        $this->otherAdmin = $this->makeUser('Admin Dua', 'admin.dua@test.local', Role::Admin, null);
        $this->student = $this->makeUser('Budi', 'budi@test.local', Role::Mahasiswa, '20230001');
        $this->otherStudent = $this->makeUser('Ayu', 'ayu@test.local', Role::Mahasiswa, '20230002');
    }

    private function makeUser(string $name, string $email, Role $role, ?string $nim): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'nim' => $nim,
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeTicket(Priority $priority = Priority::Sedang): Ticket
    {
        return app(TicketService::class)->create($this->student, [
            'title' => 'Internet lab komputer sangat lambat',
            'description' => 'Koneksi hanya 1 Mbps sehingga praktikum terhambat sejak pagi.',
            'priority' => $priority->value,
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
        ]);
    }

    private function resolvedTicket(): Ticket
    {
        $ticket = $this->makeTicket();
        $ticket = app(TicketService::class)->claim($ticket, $this->admin, $ticket->version);

        return app(TicketService::class)->resolve(
            $ticket,
            $this->admin,
            $ticket->version,
            ResolutionType::Repaired,
            'Kabel jaringan sudah diganti dan koneksi diuji stabil.',
        );
    }

    /**
     * @return array<string, array{response_hours: int, resolution_hours: int}>
     */
    private function slaPayload(): array
    {
        return [
            'darurat' => ['response_hours' => 1, 'resolution_hours' => 8],
            'tinggi' => ['response_hours' => 4, 'resolution_hours' => 24],
            'sedang' => ['response_hours' => 8, 'resolution_hours' => 72],
            'rendah' => ['response_hours' => 24, 'resolution_hours' => 120],
        ];
    }

    public function test_admin_can_update_sla_policies(): void
    {
        $payload = $this->slaPayload();
        $payload['darurat'] = ['response_hours' => 2, 'resolution_hours' => 10];

        $this->actingAs($this->admin)
            ->put(route('admin.sla.update'), ['policies' => $payload])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('sla_policies', [
            'priority' => 'darurat',
            'response_hours' => 2,
            'resolution_hours' => 10,
        ]);
    }

    public function test_sla_update_rejects_resolution_before_response_and_non_admin(): void
    {
        $payload = $this->slaPayload();
        $payload['sedang']['resolution_hours'] = 4;

        $this->actingAs($this->admin)
            ->put(route('admin.sla.update'), ['policies' => $payload])
            ->assertSessionHasErrors('policies.sedang.resolution_hours');

        $this->assertDatabaseMissing('sla_policies', [
            'priority' => 'sedang',
            'resolution_hours' => 4,
        ]);

        $this->actingAs($this->student)
            ->put(route('admin.sla.update'), ['policies' => $this->slaPayload()])
            ->assertForbidden();
    }

    public function test_sla_page_and_dashboard_show_sla_health_summary(): void
    {
        $ticket = $this->makeTicket(Priority::Darurat);

        $this->travel(9)->hours();

        $this->assertSame(SlaStatus::TERLAMBAT, $ticket->fresh()->slaIndicator()['state']);

        $this->actingAs($this->admin)
            ->get(route('admin.sla.index'))
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['terlambat'] >= 1)
            ->assertSee('Tiket aktif');

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('slaSummary', fn (array $summary) => $summary['terlambat'] >= 1)
            ->assertViewHas('overdueCount', fn (int $count) => $count >= 1)
            ->assertSee('Kesehatan SLA');

        $this->actingAs($this->student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('slaSummary', fn (array $summary) => $summary['terlambat'] >= 1);
    }

    public function test_sla_indicator_reaches_hampir_terlambat_at_75_percent(): void
    {
        $ticket = $this->makeTicket(Priority::Sedang);

        $this->travelTo(now()->addHours(55));

        $this->assertSame(SlaStatus::HAMPIR_TERLAMBAT, $ticket->fresh()->slaIndicator()['state']);
        $this->assertSame('Hampir Terlambat', $ticket->fresh()->slaIndicator()['label']);
    }

    public function test_student_comment_creates_audit_and_notifies_admin(): void
    {
        $ticket = $this->makeTicket();
        app(TicketService::class)->claim($ticket, $this->admin, $ticket->version);

        $this->actingAs($this->student)
            ->post(route('tickets.comments.store', $ticket), [
                'body' => 'Apakah teknisi sudah menuju lokasi?',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ticket_comments', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->student->id,
            'body' => 'Apakah teknisi sudah menuju lokasi?',
        ]);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'user_id' => $this->student->id,
            'action' => 'commented',
        ]);

        $notification = $this->admin->notifications()->get()->first(fn ($item) => ($item->data['kind'] ?? null) === 'comment');
        $this->assertNotNull($notification);
        $this->assertSame('comment', $notification->data['kind']);
        $this->assertSame($this->student->name, $notification->data['actor']);
    }

    public function test_admin_comment_notifies_reporter_and_comment_is_protected(): void
    {
        $ticket = $this->makeTicket();
        app(TicketService::class)->claim($ticket, $this->admin, $ticket->version);

        $this->actingAs($this->admin)
            ->post(route('admin.tickets.comments.store', $ticket), [
                'body' => 'Teknisi sedang menuju lokasi, mohon tunggu.',
            ])
            ->assertRedirect();

        $notification = $this->student->notifications()->get()->first(fn ($item) => ($item->data['kind'] ?? null) === 'comment');
        $this->assertNotNull($notification);
        $this->assertSame('comment', $notification->data['kind']);
        $this->assertSame($this->admin->name, $notification->data['actor']);

        $this->actingAs($this->otherStudent)
            ->post(route('tickets.comments.store', $ticket), ['body' => 'Saya ikut memantau.'])
            ->assertForbidden();

        $this->actingAs($this->student)
            ->post(route('tickets.comments.store', $ticket), ['body' => ''])
            ->assertSessionHasErrors('body');
    }

    public function test_student_can_rate_only_once_and_admin_is_notified(): void
    {
        $ticket = $this->resolvedTicket();

        $this->actingAs($this->student)
            ->post(route('tickets.rate', $ticket), [
                'version' => $ticket->version,
                'rating' => 5,
                'review' => 'Penanganan cepat dan ramah.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fresh = $ticket->fresh();
        $this->assertSame(5, $fresh->rating);
        $this->assertSame('Penanganan cepat dan ramah.', $fresh->review);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'action' => 'rated',
        ]);

        $notification = $this->admin->notifications()->get()->first(fn ($item) => ($item->data['kind'] ?? null) === 'rating');
        $this->assertNotNull($notification);
        $this->assertSame('rating', $notification->data['kind']);

        $this->actingAs($this->student)
            ->post(route('tickets.rate', $ticket), [
                'version' => $fresh->version,
                'rating' => 4,
            ])
            ->assertStatus(422);

        $this->assertSame(5, $ticket->fresh()->rating);
    }

    public function test_other_student_cannot_rate_someone_elses_ticket(): void
    {
        $ticket = $this->resolvedTicket();

        $this->actingAs($this->otherStudent)
            ->post(route('tickets.rate', $ticket), [
                'version' => $ticket->version,
                'rating' => 1,
            ])
            ->assertForbidden();
    }

    public function test_profile_can_be_updated_and_password_changed(): void
    {
        $this->actingAs($this->student)
            ->put(route('profile.update'), [
                'name' => 'Budi Santoso',
                'nim' => '20230001',
                'email' => 'budi.baru@test.local',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $this->student->id,
            'name' => 'Budi Santoso',
            'email' => 'budi.baru@test.local',
        ]);

        $this->actingAs($this->student)
            ->put(route('profile.password'), [
                'current_password' => 'password-salah',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($this->student)
            ->put(route('profile.password'), [
                'current_password' => 'password',
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('passwordbaru123', $this->student->fresh()->password));
    }

    public function test_notifications_can_be_filtered_read_and_marked_all(): void
    {
        $this->resolvedTicket();

        $this->actingAs($this->student)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewHas('filter', 'all')
            ->assertViewHas('unreadCount', fn (int $count) => $count > 0);

        $this->actingAs($this->student)
            ->get(route('notifications.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertViewHas('filter', 'unread');

        $notification = $this->student->notifications()->firstOrFail();

        $this->actingAs($this->student)
            ->get(route('notifications.read', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($this->student)
            ->post(route('notifications.readAll'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $this->student->unreadNotifications()->count());
    }

    public function test_report_export_uses_period_and_includes_sla_columns(): void
    {
        $todayTicket = $this->makeTicket();

        $this->travelTo(now()->subDays(40));
        $oldTicket = $this->makeTicket();
        $this->travelBack();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.export', [
            'from' => now()->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Indikator SLA', $csv);
        $this->assertStringContainsString('Komentar', $csv);
        $this->assertStringContainsString($todayTicket->code, $csv);
        $this->assertStringNotContainsString($oldTicket->code, $csv);
    }

    public function test_report_page_shows_period_summary(): void
    {
        $ticket = $this->makeTicket();
        app(TicketService::class)->comment($ticket, $this->student, 'Mohon dicek hari ini.');

        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', [
                'from' => now()->format('Y-m-d'),
                'to' => now()->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertViewHas('total', 1)
            ->assertViewHas('commentCount', 1)
            ->assertViewHas('resolutionRate', 0);
    }

    public function test_report_rejects_invalid_period(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.index', [
                'from' => now()->format('Y-m-d'),
                'to' => now()->subDay()->format('Y-m-d'),
            ]))
            ->assertSessionHasErrors('to');
    }
}
