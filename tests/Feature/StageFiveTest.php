<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Models\Category;
use App\Models\Location;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class StageFiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function student(): User
    {
        return User::query()->where('email', 'mahasiswa@campuscare.test')->firstOrFail();
    }

    private function admin(): User
    {
        return User::query()->where('email', 'admin@campuscare.test')->firstOrFail();
    }

    public function test_home_and_student_dashboard_follow_saved_sla_policies(): void
    {
        SlaPolicy::query()->where('priority', Priority::Rendah->value)->update([
            'response_hours' => 30,
            'resolution_hours' => 200,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('30 jam')
            ->assertSee('200 jam')
            ->assertDontSee('120 jam');

        $this->actingAs($this->student())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('30 jam')
            ->assertSee('200 jam')
            ->assertDontSee('120 jam');
    }

    public function test_custom_error_pages_render_with_branded_layout(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Lewati ke konten utama', false)
            ->assertSee('Ke beranda');

        $this->actingAs($this->student())
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Halaman yang Anda buka membutuhkan role');

        foreach ([
            'errors.419' => 'Sesi Anda berakhir',
            'errors.429' => 'Terlalu banyak permintaan',
            'errors.500' => 'Terjadi kesalahan pada server',
        ] as $view => $text) {
            $this->view($view)->assertSee($text);
        }

        $this->view('errors.409', ['message' => 'Versi tiket sudah usang.'])
            ->assertSee('Versi tiket sudah usang.');

        $this->view('errors.422', ['message' => 'Transisi ini dilarang.'])
            ->assertSee('Transisi ini dilarang.');
    }

    public function test_layouts_expose_accessibility_landmarks_and_skip_link(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="id"', false)
            ->assertSee('Lewati ke konten utama')
            ->assertSee('id="main-content"', false)
            ->assertSee('aria-label="Navigasi utama"', false);

        $this->actingAs($this->student())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee('aria-label="Menu akun ', false)
            ->assertSee('aria-label="Notifikasi', false);
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        $key = 'throttle@test.local|127.0.0.1';
        RateLimiter::clear($key);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            RateLimiter::hit($key, 60);
        }

        $response = $this->post(route('login.store'), [
            'email' => 'throttle@test.local',
            'password' => 'password-salah',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan login',
            (string) session('errors')?->first('email'),
        );

        RateLimiter::clear($key);
    }

    public function test_ticket_queue_is_paginated_and_fast_with_one_thousand_tickets(): void
    {
        $admin = $this->admin();
        $student = $this->student();
        $category = Category::query()->firstOrFail();
        $location = Location::query()->firstOrFail();
        $now = now()->toDateTimeString();

        $rows = [];
        for ($i = 1; $i <= 1000; $i++) {
            $rows[] = [
                'code' => 'CC-TEST-'.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'user_id' => $student->id,
                'category_id' => $category->id,
                'location_id' => $location->id,
                'assignee_id' => null,
                'title' => 'Tiket uji performa '.$i,
                'description' => 'Data uji untuk memastikan daftar tiket tetap cepat.',
                'priority' => 'rendah',
                'status' => 'open',
                'version' => 1,
                'response_due_at' => $now,
                'resolution_due_at' => $now,
                'responded_at' => null,
                'resolved_at' => null,
                'reopened_at' => null,
                'resolution_type' => null,
                'resolution_note' => null,
                'rating' => null,
                'review' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            Ticket::query()->insert($chunk);
        }

        $this->assertSame(1005, Ticket::query()->count());

        // Pemanasan view cache sebelum pengukuran.
        $this->actingAs($admin)->get(route('admin.tickets.index'))->assertOk();

        $startedAt = microtime(true);
        $response = $this->actingAs($admin)->get(route('admin.tickets.index'));
        $elapsed = microtime(true) - $startedAt;

        $response->assertOk()->assertViewHas(
            'tickets',
            fn ($tickets) => $tickets->total() === 1005 && $tickets->perPage() === 10,
        );

        $this->assertLessThan(2.0, $elapsed, "Daftar tiket membutuhkan {$elapsed} detik untuk 1.005 tiket.");
    }
}
