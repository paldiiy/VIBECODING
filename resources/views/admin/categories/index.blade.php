@extends('layouts.app')

@section('title', 'Kategori')
@section('heading', 'Kategori Fasilitas')
@section('subheading', 'Tambah, ubah, atau nonaktifkan kategori pengaduan')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger border-0 d-flex align-items-start gap-2" role="alert" style="font-size:.84rem;border-radius:12px">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            <div class="fw-semibold">Perubahan belum tersimpan.</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-4">
        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Tambah kategori</h2></div>
            <div class="cc-card-body">
                <form method="POST" action="{{ route('admin.categories.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="create">
                    <div class="mb-3">
                        <label class="form-label" for="name">Nama kategori</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('_form') === 'create' ? old('name') : '' }}" placeholder="Contoh: Lift & Eskalator" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="group">Grup</label>
                        <select class="form-select @error('group') is-invalid @enderror" id="group" name="group" required>
                            @foreach ($groups as $group)
                                <option value="{{ $group->value }}" @selected(old('_form') === 'create' && old('group') === $group->value)>{{ $group->label() }}</option>
                            @endforeach
                        </select>
                        @error('group')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Simpan kategori</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="cc-card">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Daftar kategori</h2>
                <span class="cc-muted" style="font-size:.76rem">{{ $categories->count() }} kategori</span>
            </div>
            <div class="table-responsive">
                <table class="table cc-table">
                    <thead><tr><th>Nama</th><th>Grup</th><th>Tiket</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td><span class="cc-badge badge-soft-{{ $category->group->badge() }}">{{ $category->group->value }}</span></td>
                                <td>{{ $category->tickets_count }}</td>
                                <td>
                                    <span class="cc-badge badge-soft-{{ $category->is_active ? 'success' : 'secondary' }}">
                                        <span class="cc-dot"></span>{{ $category->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#editCategory{{ $category->id }}"
                                                title="Ubah kategori" aria-label="Ubah kategori">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.categories.toggle', $category) }}">
                                            @csrf
                                            <button class="btn btn-soft btn-sm" title="{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $category->is_active ? 'Nonaktifkan' : 'Aktifkan' }} kategori">
                                                <i class="bi {{ $category->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center cc-muted py-4">Belum ada kategori. Tambahkan kategori pertama.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach ($categories as $category)
    @php($editing = old('_form') === 'edit-'.$category->id)
    <div class="modal fade" id="editCategory{{ $category->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.categories.update', $category) }}" style="border-radius:16px">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="edit-{{ $category->id }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Ubah kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div>
                        <label class="form-label">Nama</label>
                        <input type="text" name="name" value="{{ $editing ? old('name') : $category->name }}" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Grup</label>
                        <select name="group" class="form-select" required>
                            @foreach ($groups as $group)
                                <option value="{{ $group->value }}" @selected($editing ? old('group') === $group->value : $category->group === $group)>{{ $group->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const submitted = @json(old('_form'));
    if (typeof submitted !== 'string' || !submitted.startsWith('edit-')) return;

    const modal = document.getElementById('editCategory' + submitted.split('-')[1]);
    if (modal) new bootstrap.Modal(modal).show();
});
</script>
@endpush
