@extends('layouts.app')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Pengguna')
@section('subheading', 'Admin membuat akun admin dan mahasiswa, mengubah data, mereset password, serta mengaktifkan atau menonaktifkan akun.')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="cc-stat">
            <div class="cc-stat-icon tone-primary"><i class="bi bi-people"></i></div>
            <div class="cc-stat-value">{{ $totalAdmin + $totalMahasiswa }}</div>
            <div class="cc-stat-label">Total pengguna</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cc-stat">
            <div class="cc-stat-icon tone-info"><i class="bi bi-shield-check"></i></div>
            <div class="cc-stat-value">{{ $totalAdmin }}</div>
            <div class="cc-stat-label">Admin</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cc-stat">
            <div class="cc-stat-icon tone-success"><i class="bi bi-mortarboard"></i></div>
            <div class="cc-stat-value">{{ $totalMahasiswa }}</div>
            <div class="cc-stat-label">Mahasiswa</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="cc-stat">
            <div class="cc-stat-icon tone-warning"><i class="bi bi-person-plus"></i></div>
            <div class="cc-stat-value">{{ $users->total() }}</div>
            <div class="cc-stat-label">Hasil filter</div>
        </div>
    </div>
</div>

<div class="cc-card mb-4">
    <div class="cc-card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5 col-lg-5">
                <label class="form-label" for="q">Cari pengguna</label>
                <input type="text" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control"
                       placeholder="Nama, NIM, atau email">
            </div>
            <div class="col-6 col-md-3 col-lg-3">
                <label class="form-label" for="role">Role</label>
                <select name="role" id="role" class="form-select">
                    <option value="">Semua role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Cari</button>
            </div>
            <div class="col-12 col-md-2 col-lg-2 d-grid">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#createUserModal">
                    <i class="bi bi-person-plus me-1"></i> Tambah Akun
                </button>
            </div>
        </form>
    </div>
</div>

<div class="cc-card">
    <div class="cc-card-header">
        <h2 class="cc-card-title">Daftar pengguna</h2>
        <span class="cc-muted" style="font-size:.76rem">{{ $users->total() }} akun · tidak ada penghapusan permanen</span>
    </div>
    <div class="table-responsive">
        <table class="table cc-table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>NIM</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Dibuat oleh</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <x-avatar :user="$user" size="sm" />
                                <div>
                                    <div class="fw-semibold" style="font-size:.82rem">{{ $user->name }}</div>
                                    <div class="cc-muted" style="font-size:.7rem">
                                        Bergabung {{ $user->created_at->translatedFormat('d M Y') }}
                                        @if ($user->id === auth()->id()) · <span class="text-primary">Akun Anda</span> @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:.8rem">{{ $user->nim ?? '—' }}</td>
                        <td style="font-size:.8rem" class="text-break">{{ $user->email }}</td>
                        <td>
                            <span class="cc-badge badge-soft-{{ $user->isAdmin() ? 'primary' : 'secondary' }}">
                                {{ $user->role->label() }}
                            </span>
                        </td>
                        <td class="cc-muted" style="font-size:.76rem">{{ $user->creator?->name ?? 'Seeder sistem' }}</td>
                        <td>
                            <span class="cc-badge badge-soft-{{ $user->is_active ? 'success' : 'danger' }}">
                                <span class="cc-dot"></span>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#editUser{{ $user->id }}"
                                        title="Ubah data" aria-label="Ubah data pengguna">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#passwordUser{{ $user->id }}"
                                        title="Reset password" aria-label="Reset password pengguna">
                                    <i class="bi bi-key"></i>
                                </button>
                                @if ($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}"
                                          onsubmit="return confirm('{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?')">
                                        @csrf
                                        <button class="btn btn-soft btn-sm" title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun">
                                            <i class="bi {{ $user->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center cc-muted py-4">Tidak ada pengguna yang cocok dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 border-top">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Modal tambah akun --}}
<div class="modal fade" id="createUserModal" tabindex="-1" aria-labelledby="createUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0" method="POST" action="{{ route('admin.users.store') }}" style="border-radius:16px">
            @csrf
            <input type="hidden" name="_form" value="create">
            <div class="modal-header border-0">
                <h2 class="modal-title h5" id="createUserModalLabel" style="font-size:1rem">Tambah akun baru</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body vstack gap-3">
                <div>
                    <label class="form-label" for="createName">Nama lengkap</label>
                    <input type="text" id="createName" name="name" class="form-control" value="{{ old('_form') === 'create' ? old('name') : '' }}" required>
                </div>
                <div>
                    <label class="form-label" for="createEmail">Email</label>
                    <input type="email" id="createEmail" name="email" class="form-control" value="{{ old('_form') === 'create' ? old('email') : '' }}" required>
                </div>
                <div>
                    <label class="form-label" for="createRole">Role</label>
                    <select id="createRole" name="role" class="form-select" data-role-select required>
                        <option value="mahasiswa" @selected(old('_form') !== 'create' || old('role') === 'mahasiswa')>Mahasiswa</option>
                        <option value="admin" @selected(old('_form') === 'create' && old('role') === 'admin')>Admin</option>
                    </select>
                </div>
                <div data-nim-field>
                    <label class="form-label" for="createNim">NIM <span class="cc-muted fw-normal">(wajib untuk mahasiswa)</span></label>
                    <input type="text" id="createNim" name="nim" class="form-control"
                           value="{{ old('_form') === 'create' ? old('nim') : '' }}" maxlength="30">
                </div>
                <div>
                    <label class="form-label" for="createPassword">Password awal</label>
                    <input type="password" id="createPassword" name="password" class="form-control" minlength="8"
                           placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                </div>
                <div>
                    <label class="form-label" for="createPasswordConfirmation">Konfirmasi password</label>
                    <input type="password" id="createPasswordConfirmation" name="password_confirmation" class="form-control"
                           minlength="8" autocomplete="new-password" required>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary"><i class="bi bi-person-plus me-1"></i> Buat akun</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal per pengguna --}}
@foreach ($users as $user)
    @php($editing = old('_form') === 'edit-'.$user->id)
    @php($resetting = old('_form') === 'password-'.$user->id)

    <div class="modal fade" id="editUser{{ $user->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.users.update', $user) }}" style="border-radius:16px">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="edit-{{ $user->id }}">
                <div class="modal-header border-0">
                    <h2 class="modal-title h5" style="font-size:1rem">Ubah data {{ $user->name }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div>
                        <label class="form-label">Nama lengkap</label>
                        <input type="text" name="name" class="form-control" value="{{ $editing ? old('name') : $user->name }}" required>
                    </div>
                    <div>
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ $editing ? old('email') : $user->email }}" required>
                    </div>
                    <div>
                        <label class="form-label">NIM {{ $user->isMahasiswa() ? '' : '(tidak berlaku untuk admin)' }}</label>
                        <input type="text" name="nim" class="form-control" maxlength="30"
                               value="{{ $editing ? old('nim') : $user->nim }}"
                               @if ($user->isMahasiswa()) required @else disabled @endif>
                        @if ($user->isAdmin())
                            <div class="form-text">NIM hanya diisi untuk akun mahasiswa.</div>
                        @endif
                    </div>
                    <div>
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" value="{{ $user->role->label() }}" disabled>
                        <div class="form-text">Role tidak dapat diubah agar riwayat tiket tetap konsisten.</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary">Simpan perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="passwordUser{{ $user->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.users.password', $user) }}" style="border-radius:16px">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form" value="password-{{ $user->id }}">
                <div class="modal-header border-0">
                    <h2 class="modal-title h5" style="font-size:1rem">Reset password {{ $user->name }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <p class="cc-muted mb-0" style="font-size:.82rem">
                        Password lama tidak dapat dilihat. Tetapkan password baru dan sampaikan kepada pengguna.
                    </p>
                    <div>
                        <label class="form-label">Password baru</label>
                        <input type="password" name="password" class="form-control" minlength="8"
                               placeholder="Minimal 8 karakter" autocomplete="new-password" required>
                    </div>
                    <div>
                        <label class="form-label">Konfirmasi password baru</label>
                        <input type="password" name="password_confirmation" class="form-control" minlength="8"
                               autocomplete="new-password" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary"><i class="bi bi-key me-1"></i> Reset password</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-role-select]').forEach(function (select) {
        const form = select.closest('form');
        const wrapper = form.querySelector('[data-nim-field]');
        const input = wrapper ? wrapper.querySelector('input') : null;

        function sync() {
            const isStudent = select.value === 'mahasiswa';
            if (wrapper) wrapper.classList.toggle('d-none', !isStudent);
            if (input) {
                input.required = isStudent;
                if (!isStudent) input.value = '';
            }
        }

        select.addEventListener('change', sync);
        sync();
    });

    const submitted = @json(old('_form'));
    if (!submitted) return;

    let modalId = null;
    if (submitted === 'create') {
        modalId = 'createUserModal';
    } else if (submitted.startsWith('edit-')) {
        modalId = 'editUser' + submitted.split('-')[1];
    } else if (submitted.startsWith('password-')) {
        modalId = 'passwordUser' + submitted.split('-')[1];
    }

    const modal = modalId ? document.getElementById(modalId) : null;
    if (modal) new bootstrap.Modal(modal).show();
});
</script>
@endpush
