<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class TicketStateMachineApiTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $otherStudent;

    private User $adminA;

    private User $adminB;

    private int $categoryId;

    private int $locationId;

    protected function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Jaringan & Internet', 'group' => 'IT', 'is_active' => true]);
        $location = Location::create(['building' => 'Gedung B', 'room' => 'Lab B301', 'is_active' => true]);

        $this->adminA = User::factory()->admin()->create(['name' => 'Admin A', 'email' => 'admin.a@test.local']);
        $this->adminB = User::factory()->admin()->create(['name' => 'Admin B', 'email' => 'admin.b@test.local']);
        $this->student = User::factory()->mahasiswa()->create([
            'name' => 'Pelapor',
            'email' => 'pelapor@test.local',
            'nim' => '20260001',
        ]);
        $this->otherStudent = User::factory()->mahasiswa()->create([
            'name' => 'Pelapor Lain',
            'email' => 'lain@test.local',
            'nim' => '20260002',
        ]);

        $this->categoryId = $category->id;
        $this->locationId = $location->id;
    }

    private function makeTicket(): Ticket
    {
        return app(TicketService::class)->create($this->student, [
            'title' => 'Jaringan lab B301 mati total sejak pagi',
            'description' => 'Seluruh komputer di lab tidak dapat terhubung ke internet.',
            'priority' => Priority::Tinggi->value,
            'category_id' => $this->categoryId,
            'location_id' => $this->locationId,
        ]);
    }

    private function actions(Ticket $ticket): array
    {
        return TicketHistory::query()
            ->where('ticket_id', $ticket->id)
            ->orderBy('id')
            ->pluck('action')
            ->all();
    }

    public function test_api_supports_full_admin_lifecycle_with_audit_trail(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.assignee.id', $this->adminA->id);

        $this->postJson("/api/v1/tickets/{$ticket->id}/transfer", [
            'version' => 2,
            'assignee_id' => $this->adminB->id,
            'reason' => 'Penanganan butuh akses jaringan, bukan listrik.',
        ])
            ->assertOk()
            ->assertJsonPath('data.version', 3)
            ->assertJsonPath('data.assignee.id', $this->adminB->id);

        Sanctum::actingAs($this->adminB);
        $this->postJson("/api/v1/tickets/{$ticket->id}/release", [
            'version' => 3,
            'reason' => 'Alat uji jaringan sedang dipakai admin lain.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.version', 4);

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 4])
            ->assertOk()
            ->assertJsonPath('data.version', 5);

        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 5,
            'resolution_type' => ResolutionType::Repaired->value,
            'note' => 'Switch distribusi diganti dan seluruh lab diuji normal.',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.version', 6)
            ->assertJsonPath('data.resolution_type', 'repaired');

        $fresh = $ticket->fresh();
        $this->assertSame(TicketStatus::Resolved, $fresh->status);
        $this->assertSame($this->adminA->id, $fresh->assignee_id);
        $this->assertSame(6, $fresh->version);

        $this->assertSame(
            ['created', 'claimed', 'transferred', 'released', 'claimed', 'resolved'],
            $this->actions($ticket),
        );

        $this->assertSame(1, TicketHistory::query()->where('ticket_id', $ticket->id)->where('action', 'resolved')->count());
    }

    public function test_api_rejects_stale_version_with_409_and_writes_no_extra_audit(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();

        Sanctum::actingAs($this->adminB);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])
            ->assertStatus(409)
            ->assertJsonPath('code', 'conflict');

        $fresh = $ticket->fresh();
        $this->assertSame(2, $fresh->version);
        $this->assertSame($this->adminA->id, $fresh->assignee_id);
        $this->assertSame(['created', 'claimed'], $this->actions($ticket));
    }

    public function test_api_rejects_invalid_state_transition_with_422(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 1,
            'resolution_type' => 'repaired',
            'note' => 'Mencoba menyelesaikan tiket yang belum diambil.',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_transition');

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
        $this->assertSame(['created'], $this->actions($ticket));
    }

    public function test_resolved_ticket_priority_cannot_be_changed(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();
        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 2,
            'resolution_type' => 'repaired',
            'note' => 'Perangkat sudah diganti dan diuji normal.',
        ])->assertOk();

        $this->patchJson("/api/v1/tickets/{$ticket->id}/priority", [
            'version' => 3,
            'priority' => 'darurat',
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_transition');

        $this->assertSame(Priority::Tinggi, $ticket->fresh()->priority);
    }

    public function test_student_cannot_manage_tickets_and_admin_cannot_reopen(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->student);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertForbidden();
        $this->patchJson("/api/v1/tickets/{$ticket->id}/priority", [
            'version' => 1,
            'priority' => 'darurat',
        ])->assertForbidden();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/reopen", [
            'version' => 1,
            'reason' => 'Mencoba membuka ulang sebagai admin.',
        ])->assertForbidden();
    }

    public function test_api_rate_endpoint_updates_version_and_rejects_duplicate_rating(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();
        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 2,
            'resolution_type' => 'repaired',
            'note' => 'Kabel UTP diganti dan koneksi kembali normal.',
        ])->assertOk();

        Sanctum::actingAs($this->student);
        $this->postJson("/api/v1/tickets/{$ticket->id}/rate", [
            'version' => 3,
            'rating' => 5,
            'review' => 'Penanganan cepat dan rapi.',
        ])
            ->assertOk()
            ->assertJsonPath('data.rating', 5)
            ->assertJsonPath('data.version', 4);

        $this->assertSame(['created', 'claimed', 'resolved', 'rated'], $this->actions($ticket));

        $this->postJson("/api/v1/tickets/{$ticket->id}/rate", [
            'version' => 4,
            'rating' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'invalid_transition');

        $this->assertSame(5, $ticket->fresh()->rating);
    }

    public function test_other_student_cannot_rate_someone_elses_ticket(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();
        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 2,
            'resolution_type' => 'repaired',
            'note' => 'Perangkat sudah diperbaiki dan diuji.',
        ])->assertOk();

        Sanctum::actingAs($this->otherStudent);
        $this->postJson("/api/v1/tickets/{$ticket->id}/rate", [
            'version' => 3,
            'rating' => 4,
        ])->assertForbidden();
    }

    public function test_api_histories_endpoint_exposes_audit_details(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->student);

        $response = $this->getJson("/api/v1/tickets/{$ticket->id}/histories")->assertOk();

        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('data.0.action', 'created');
        $response->assertJsonPath('data.0.from_version', 0);
        $response->assertJsonPath('data.0.to_version', 1);
        $response->assertJsonPath('data.0.user', 'Pelapor');
    }

    public function test_web_and_api_share_the_same_state_machine(): void
    {
        $ticket = $this->makeTicket();

        // Aksi lewat web memakai TicketService.
        $this->actingAs($this->adminA)
            ->post(route('admin.tickets.claim', $ticket), ['version' => 1])
            ->assertRedirect();

        $this->assertSame(2, $ticket->fresh()->version);

        // Aksi lanjutan lewat API melihat versi yang sama.
        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/resolve", [
            'version' => 2,
            'resolution_type' => 'repaired',
            'note' => 'Diselesaikan lewat API setelah diambil lewat web.',
        ])
            ->assertOk()
            ->assertJsonPath('data.version', 3)
            ->assertJsonPath('data.status', 'resolved');

        $this->assertSame(['created', 'claimed', 'resolved'], $this->actions($ticket));
    }

    public function test_web_actions_require_admin_role(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->student)
            ->post(route('admin.tickets.claim', $ticket), ['version' => 1])
            ->assertForbidden();

        $this->assertSame(TicketStatus::Open, $ticket->fresh()->status);
    }

    public function test_api_validates_version_reason_and_transfer_target(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);

        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('version');

        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();

        $this->postJson("/api/v1/tickets/{$ticket->id}/release", [
            'version' => 2,
            'reason' => 'pendek',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->postJson("/api/v1/tickets/{$ticket->id}/transfer", [
            'version' => 2,
            'assignee_id' => $this->student->id,
            'reason' => 'Mencoba mengalihkan ke mahasiswa.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignee_id');

        $this->postJson("/api/v1/tickets/{$ticket->id}/transfer", [
            'version' => 2,
            'assignee_id' => $this->adminA->id,
            'reason' => 'Mencoba mengalihkan ke diri sendiri.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('assignee_id');

        $this->assertSame(TicketStatus::InProgress, $ticket->fresh()->status);
        $this->assertSame($this->adminA->id, $ticket->fresh()->assignee_id);
    }

    public function test_audit_trail_is_append_only(): void
    {
        $ticket = $this->makeTicket();
        $history = $ticket->histories()->firstOrFail();

        try {
            $history->update(['note' => 'Diubah diam-diam']);
            $this->fail('Audit trail seharusnya menolak perubahan.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        try {
            $history->delete();
            $this->fail('Audit trail seharusnya menolak penghapusan.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('append-only', $exception->getMessage());
        }

        $this->assertDatabaseHas('ticket_histories', ['id' => $history->id]);
    }

    public function test_audit_records_ip_and_actor_for_http_actions(): void
    {
        $ticket = $this->makeTicket();

        Sanctum::actingAs($this->adminA);
        $this->postJson("/api/v1/tickets/{$ticket->id}/claim", ['version' => 1])->assertOk();

        $claimed = TicketHistory::query()
            ->where('ticket_id', $ticket->id)
            ->where('action', 'claimed')
            ->firstOrFail();

        $this->assertSame($this->adminA->id, $claimed->user_id);
        $this->assertNotNull($claimed->ip_address);
        $this->assertSame(1, $claimed->from_version);
        $this->assertSame(2, $claimed->to_version);
    }
}
