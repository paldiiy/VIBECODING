<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'role']);

        $users = User::query()
            ->with('creator')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($builder) use ($term) {
                    $builder->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('nim', 'like', "%{$term}%");
                });
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->withCount('tickets')
            ->orderByDesc('is_active')
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => Role::cases(),
            'totalAdmin' => User::query()->where('role', Role::Admin)->count(),
            'totalMahasiswa' => User::query()->where('role', Role::Mahasiswa)->count(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = Role::from($data['role']);

        User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            // NIM hanya berlaku untuk mahasiswa; akun admin selalu kosong.
            'nim' => $role === Role::Mahasiswa ? $data['nim'] : null,
            'password' => $data['password'],
            'role' => $role,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun '.$role->label().' berhasil dibuat. Sampaikan password awal kepada pengguna.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'nim' => $user->isMahasiswa() ? $data['nim'] : null,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data akun '.$user->name.' diperbarui.');
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update(['password' => $request->validated('password')]);

        // Sesi/token lama tidak boleh tetap aktif setelah password direset.
        $user->tokens()->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Password '.$user->name.' berhasil direset.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return back()->with(
            'success',
            $user->is_active ? 'Akun '.$user->name.' diaktifkan.' : 'Akun '.$user->name.' dinonaktifkan.'
        );
    }
}
