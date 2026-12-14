<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $otherStudent;

    private User $adminA;

    private User $adminB;

    private Category $category;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Jaringan & Internet', 'group' => 'IT', 'is_active' => true]);
        $this->location = Location::create(['building' => 'Gedung A', 'room' => 'Lab A201', 'is_active' => true]);

        $this->adminA = $this->makeUser('Admin A', 'admin.a@test.local', Role::Admin, null);
        $this->adminB = $this->makeUser('Admin B', 'admin.b@test.local', Role::Admin, null);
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

    public function test_ticket_creation_generates_code_version_and_audit(): void
    {
        $ticket = $this->makeTicket();

        $this->assertMatchesRegularExpression('/^CC-\d{4}-0001$/', $ticket->code);
        $this->assertSame(1, $ticket->version);
        $this->assertSame(TicketStatus::Open, $ticket->status);
        $this->assertSame(1, $ticket->histories()->where('action', 'created')->count());
        $this->assertNull($ticket->responded_at);
    }

    public function test_two_admins_claim_same_version_one_succeeds_one_conflicts(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->adminA)
            ->post(route('admin.tickets.claim', $ticket), ['version' => 1])
            ->assertRedirect();

        $this->actingAs($this->adminB)
            ->post(route('admin.tickets.claim', $ticket), ['version' => 1])
            ->assertStatus(409);

        $fresh = $ticket->fresh();

        $this->assertSame(TicketStatus::InProgress, $fresh->status);
        $this->assertSame($this->adminA->id, $fresh->assignee_id);
        $this->assertSame(2, $fresh->version);
        $this->assertSame(1, $fresh->histories()->where('action', 'claimed')->count());
        $this->assertSame(0, $fresh->histories()->where('action', 'released')->count());
    }

    public function test_resolving_with_stale_version_is_rejected_and_data_unchanged(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->adminA)->post(route('admin.tickets.claim', $ticket), ['version' => 1]);

        $this->actingAs($this->adminA)
            ->post(route('admin.tickets.resolve', $ticket), [
                'version' => 1,
                'resolution_type' => 'repaired',
                'note' => 'Kabel jaringan sudah diganti total.',
            ])
            ->assertStatus(409);

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::InProgress, $fresh->status);
        $this->assertSame(2, $fresh->version);
    }

    public function test_open_ticket_cannot_jump_straight_to_resolved(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->adminA)
            ->post(route('admin.tickets.resolve', $ticket), [
                'version' => 1,
                'resolution_type' => 'repaired',
                'note' => 'Mencoba menyelesaikan tanpa mengambil tiket.',
            ])
            ->assertStatus(422);

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_audit_failure_rolls_back_the_ticket_change(): void
    {
        $ticket = $this->makeTicket();

        $before = $ticket->histories()->count();

        TicketHistory::creating(function () {
            throw new RuntimeException('Audit storage gagal (simulasi).');
        });

        try {
            app(TicketService::class)->claim($ticket, $this->adminA, 1);
            $this->fail('Seharusnya transaksi gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Audit storage gagal', $exception->getMessage());
        }

        $fresh = $ticket->fresh();

        $this->assertSame(TicketStatus::Open, $fresh->status);
        $this->assertNull($fresh->assignee_id);
        $this->assertSame(1, $fresh->version);
        $this->assertSame($before, $fresh->histories()->count());
    }

    public function test_student_cannot_open_another_students_ticket(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->otherStudent)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_student_can_reopen_only_within_three_days(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->adminA)->post(route('admin.tickets.claim', $ticket), ['version' => 1]);
        $this->actingAs($this->adminA)->post(route('admin.tickets.resolve', $ticket), [
            'version' => 2,
            'resolution_type' => 'repaired',
            'note' => 'Perangkat sudah diuji dan normal kembali.',
        ]);

        $resolved = $ticket->fresh();
        $this->assertSame(3, $resolved->version);

        $this->actingAs($this->student)
            ->post(route('tickets.reopen', $ticket), [
                'version' => 3,
                'reason' => 'Internet kembali putus setelah satu jam.',
            ])
            ->assertRedirect();

        $reopened = $ticket->fresh();
        $this->assertSame(TicketStatus::Open, $reopened->status);
        $this->assertSame(4, $reopened->version);
        $this->assertNotNull($reopened->reopened_at);
        $this->assertNull($reopened->assignee_id);

        // Simulasikan tiket selesai lebih dari 3 hari lalu.
        $reopened->forceFill(['status' => 'resolved', 'resolved_at' => now()->subDays(4)])->save();

        $this->actingAs($this->student)
            ->post(route('tickets.reopen', $ticket), [
                'version' => 4,
                'reason' => 'Mencoba membuka ulang di luar batas waktu.',
            ])
            ->assertStatus(422);
    }

    public function test_sla_indicator_marks_overdue_ticket(): void
    {
        $ticket = $this->makeTicket(Priority::Tinggi);

        $ticket->forceFill(['resolution_due_at' => now()->subHours(2)])->save();

        $fresh = $ticket->fresh();
        $this->assertTrue($fresh->isOverdue());
        $this->assertSame('terlambat', $fresh->slaIndicator()['state']);
    }

    public function test_api_returns_conflict_and_limits_students_to_own_tickets(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->otherStudent);
        $this->getJson('/api/v1/tickets')->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();

        Sanctum::actingAs($this->adminB);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');
    }

    public function test_api_student_cannot_see_other_students_ticket(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->otherStudent);
        $this->getJson("/api/v1/tickets/{$ticket->id}")->assertForbidden();
    }

    public function test_priority_change_recalculates_sla_and_records_audit(): void
    {
        $ticket = $this->makeTicket(Priority::Rendah);
        $oldDue = $ticket->resolution_due_at->copy();

        $this->actingAs($this->adminA)
            ->post(route('admin.tickets.priority', $ticket), [
                'version' => 1,
                'priority' => 'darurat',
            ])
            ->assertRedirect();

        $fresh = $ticket->fresh();

        $this->assertSame(Priority::Darurat, $fresh->priority);
        $this->assertTrue($fresh->resolution_due_at->lessThan($oldDue));
        $this->assertSame(1, $fresh->histories()->where('action', 'priority_changed')->count());
    }
}
