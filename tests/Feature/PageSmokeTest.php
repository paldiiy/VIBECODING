<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_all_student_pages_render(): void
    {
        $student = User::query()->where('email', 'mahasiswa@campuscare.test')->firstOrFail();
        $ticket = Ticket::query()->where('user_id', $student->id)->firstOrFail();

        foreach ([
            route('dashboard'),
            route('tickets.index'),
            route('tickets.index', ['status' => 'open', 'q' => 'AC']),
            route('tickets.create'),
            route('tickets.show', $ticket),
            route('profile.edit'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($student)->get($url)->assertOk();
        }
    }

    public function test_all_admin_pages_render(): void
    {
        $admin = User::query()->where('email', 'admin@campuscare.test')->firstOrFail();
        $ticket = Ticket::query()->firstOrFail();

        foreach ([
            route('admin.dashboard'),
            route('admin.tickets.index'),
            route('admin.tickets.index', ['status' => 'open', 'sla' => 'terlambat', 'sort' => 'priority']),
            route('admin.tickets.index', ['sla' => 'hampir']),
            route('admin.tickets.index', ['assignee' => 'unassigned']),
            route('admin.tickets.show', $ticket),
            route('admin.categories.index'),
            route('admin.locations.index'),
            route('admin.sla.index'),
            route('admin.users.index'),
            route('admin.audit.index'),
            route('admin.reports.index'),
            route('profile.edit'),
            route('notifications.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_report_export_downloads_csv(): void
    {
        $admin = User::query()->where('email', 'admin@campuscare.test')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.reports.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
    }

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_cannot_access_admin_pages(): void
    {
        $student = User::query()->where('email', 'mahasiswa@campuscare.test')->firstOrFail();

        $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    }
}
