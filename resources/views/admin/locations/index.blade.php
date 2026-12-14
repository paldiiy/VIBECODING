@extends('layouts.app')

@section('title', 'Lokasi')
@section('heading', 'Lokasi Kampus')
@section('subheading', 'Gedung dan ruang yang dapat dipilih pelapor')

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
            <div class="cc-card-header"><h2 class="cc-card-title">Tambah lokasi</h2></div>
            <div class="cc-card-body">
                <form method="POST" action="{{ route('admin.locations.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="create">
                    <div class="mb-3">
                        <label class="form-label" for="building">Gedung</label>
                        <input type="text" class="form-control @error('building') is-invalid @enderror" id="building" name="building"
                               value="{{ old('_form') === 'create' ? old('building') : '' }}" placeholder="Contoh: Gedung D" required>
                        @error('building')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="room">Ruang <span class="cc-muted fw-normal">(opsional)</span></label>
                        <input type="text" class="form-control @error('room') is-invalid @enderror" id="room" name="room"
                               value="{{ old('_form') === 'create' ? old('room') : '' }}" placeholder="Contoh: Ruang D201">
                        @error('room')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i> Simpan lokasi</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="cc-card">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Daftar lokasi</h2>
                <span class="cc-muted" style="font-size:.76rem">{{ $locations->count() }} lokasi</span>
            </div>
            <div class="table-responsive">
                <table class="table cc-table">
                    <thead><tr><th>Gedung</th><th>Ruang</th><th>Tiket</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($locations as $location)
                            <tr>
                                <td class="fw-semibold">{{ $location->building }}</td>
                                <td class="cc-muted">{{ $location->room ?? '—' }}</td>
                                <td>{{ $location->tickets_count }}</td>
                                <td>
                                    <span class="cc-badge badge-soft-{{ $location->is_active ? 'success' : 'secondary' }}">
                                        <span class="cc-dot"></span>{{ $location->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#editLocation{{ $location->id }}"
                                                title="Ubah lokasi" aria-label="Ubah lokasi">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.locations.toggle', $location) }}">
                                            @csrf
                                            <button class="btn btn-soft btn-sm" title="{{ $location->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="{{ $location->is_active ? 'Nonaktifkan' : 'Aktifkan' }} lokasi">
                                                <i class="bi {{ $location->is_active ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center cc-muted py-4">Belum ada lokasi. Tambahkan lokasi pertama.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@foreach ($locations as $location)
    @php($editing = old('_form') === 'edit-'.$location->id)
    <div class="modal fade" id="editLocation{{ $location->id }}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.locations.update', $location) }}" style="border-radius:16px">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="edit-{{ $location->id }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Ubah lokasi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                    <div>
                        <label class="form-label">Gedung</label>
                        <input type="text" name="building" value="{{ $editing ? old('building') : $location->building }}" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Ruang</label>
                        <input type="text" name="room" value="{{ $editing ? old('room') : $location->room }}" class="form-control">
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

    const modal = document.getElementById('editLocation' + submitted.split('-')[1]);
    if (modal) new bootstrap.Modal(modal).show();
});
</script>
@endpush
