<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create([
            'name' => 'Admin Utama',
            'email' => 'admin.utama@test.local',
        ]);
    }

    public function test_public_registration_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Penyusup',
            'nim' => '9999999999',
            'email' => 'penyusup@test.local',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@test.local']);
    }

    public function test_only_admin_can_open_user_management(): void
    {
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($student)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_admin_can_create_another_admin(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Admin Kedua',
                'email' => 'Admin.Kedua@Test.Local',
                'role' => Role::Admin->value,
                'nim' => '9999999999',
                'password' => 'AdminKedua123!',
                'password_confirmation' => 'AdminKedua123!',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $created = User::query()->where('email', 'admin.kedua@test.local')->firstOrFail();

        $this->assertSame(Role::Admin, $created->role);
        $this->assertNull($created->nim, 'Akun admin tidak boleh menyimpan NIM.');
        $this->assertTrue($created->is_active);
        $this->assertSame($admin->id, $created->created_by);
        $this->assertTrue(Hash::check('AdminKedua123!', $created->password));
    }

    public function test_admin_can_create_mahasiswa_with_unique_nim(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Mahasiswa Baru',
                'email' => 'mahasiswa.baru@test.local',
                'role' => Role::Mahasiswa->value,
                'nim' => '20260001',
                'password' => 'Mahasiswa123!',
                'password_confirmation' => 'Mahasiswa123!',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'name' => 'Mahasiswa Baru',
            'email' => 'mahasiswa.baru@test.local',
            'nim' => '20260001',
            'role' => Role::Mahasiswa->value,
            'created_by' => $admin->id,
        ]);
    }

    public function test_mahasiswa_account_requires_nim_and_unique_identity(): void
    {
        $admin = $this->admin();
        User::factory()->mahasiswa()->create(['nim' => '20260001']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Tanpa NIM',
                'email' => 'tanpa.nim@test.local',
                'role' => Role::Mahasiswa->value,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('nim');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'NIM Ganda',
                'email' => 'nim.ganda@test.local',
                'role' => Role::Mahasiswa->value,
                'nim' => '20260001',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('nim');

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Email Ganda',
                'email' => 'admin.utama@test.local',
                'role' => Role::Admin->value,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame(2, User::query()->count());
    }

    public function test_admin_can_update_user_data_but_not_change_role(): void
    {
        $admin = $this->admin();
        $student = User::factory()->mahasiswa()->create([
            'name' => 'Nama Lama',
            'email' => 'lama@test.local',
            'nim' => '20260002',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $student), [
                'name' => 'Nama Baru',
                'email' => 'baru@test.local',
                'nim' => '20260003',
                'role' => Role::Admin->value,
            ])
            ->assertRedirect(route('admin.users.index'));

        $fresh = $student->fresh();

        $this->assertSame('Nama Baru', $fresh->name);
        $this->assertSame('baru@test.local', $fresh->email);
        $this->assertSame('20260003', $fresh->nim);
        $this->assertSame(Role::Mahasiswa, $fresh->role, 'Role tidak boleh berubah lewat form ubah data.');
    }

    public function test_admin_can_reset_user_password(): void
    {
        $admin = $this->admin();
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.password', $student), [
                'password' => 'PasswordBaru123!',
                'password_confirmation' => 'PasswordBaru123!',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('PasswordBaru123!', $student->fresh()->password));
    }

    public function test_admin_cannot_deactivate_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.users.toggle', $admin))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_deactivate_and_reactivate_other_account(): void
    {
        $admin = $this->admin();
        $student = User::factory()->mahasiswa()->create();

        $student->createToken('test-device');
        $this->assertSame(1, $student->tokens()->count());

        $this->actingAs($admin)->post(route('admin.users.toggle', $student))->assertSessionHas('success');
        $this->assertFalse($student->fresh()->is_active);
        $this->assertSame(0, $student->tokens()->count(), 'Token API harus dicabut saat akun dinonaktifkan.');

        $this->actingAs($admin)->post(route('admin.users.toggle', $student))->assertSessionHas('success');
        $this->assertTrue($student->fresh()->is_active);
    }

    public function test_inactive_account_cannot_login(): void
    {
        $student = User::factory()->mahasiswa()->inactive()->create([
            'email' => 'nonaktif@test.local',
            'password' => 'Password123!',
        ]);

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_active_accounts_can_login_and_are_sent_to_their_dashboard(): void
    {
        $admin = $this->admin();
        $student = User::factory()->mahasiswa()->create(['email' => 'aktif@test.local']);

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_seeded_demo_accounts_follow_the_specification(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@campuscare.test')->firstOrFail();
        $student = User::query()->where('email', 'mahasiswa@campuscare.test')->firstOrFail();

        $this->assertTrue(Hash::check('Admin123!', $admin->password));
        $this->assertTrue(Hash::check('Mahasiswa123!', $student->password));
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(Role::Mahasiswa, $student->role);
        $this->assertSame('Mahasiswa Demo', $student->name);
        $this->assertSame('1234567890', $student->nim);
        $this->assertSame($admin->id, $student->created_by);
        $this->assertSame(1, User::query()->where('role', Role::Admin)->count());
        $this->assertSame(1, User::query()->where('role', Role::Mahasiswa)->count());
        $this->assertSame(5, Ticket::query()->count());
    }

    public function test_seeded_demo_accounts_can_login(): void
    {
        $this->seed();

        $this->post(route('login.store'), [
            'email' => 'admin@campuscare.test',
            'password' => 'Admin123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => 'mahasiswa@campuscare.test',
            'password' => 'Mahasiswa123!',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_password_reset_link_can_be_requested_and_used(): void
    {
        Notification::fake();

        $student = User::factory()->mahasiswa()->create(['email' => 'reset@test.local']);

        $this->post(route('password.email'), ['email' => $student->email])
            ->assertSessionHas('success');

        Notification::assertSentTo($student, ResetPassword::class);

        $token = Password::broker()->createToken($student);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $student->email,
            'password' => 'PasswordBaru123!',
            'password_confirmation' => 'PasswordBaru123!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('PasswordBaru123!', $student->fresh()->password));
    }

    public function test_user_accounts_are_never_hard_deleted(): void
    {
        $admin = $this->admin();
        $student = User::factory()->mahasiswa()->create();

        $this->actingAs($admin)
            ->delete('/admin/users/'.$student->id)
            ->assertStatus(405);

        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }
}
