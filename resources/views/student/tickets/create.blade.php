@extends('layouts.app')

@section('title', 'Buat Pengaduan')
@section('heading', 'Buat Pengaduan')
@section('subheading', 'Jelaskan kerusakan sedetail mungkin agar teknisi cepat bertindak')

@section('content')
<form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="row g-4">
        <div class="col-xl-8">
            <div class="cc-card">
                <div class="cc-card-header">
                    <h2 class="cc-card-title">Detail kerusakan</h2>
                    <span class="cc-badge badge-soft-primary">Langkah 1 dari 1</span>
                </div>
                <div class="cc-card-body vstack gap-3">
                    <div>
                        <label class="form-label" for="title">Judul laporan <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title"
                               value="{{ old('title') }}" placeholder="Contoh: AC ruang A101 tidak dingin" required>
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Minimal 8 karakter, langsung ke inti masalah.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="category_id">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories->groupBy(fn ($c) => $c->group->value) as $group => $items)
                                    <optgroup label="Fasilitas {{ $group }}">
                                        @foreach ($items as $category)
                                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="location_id">Lokasi <span class="text-danger">*</span></label>
                            <select class="form-select @error('location_id') is-invalid @enderror" id="location_id" name="location_id" required>
                                <option value="">Pilih lokasi</option>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->label() }}</option>
                                @endforeach
                            </select>
                            @error('location_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Prioritas <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            @foreach ($priorities as $priority)
                                <div class="col-6 col-lg-3">
                                    <input type="radio" class="btn-check" name="priority" id="priority-{{ $priority->value }}"
                                           value="{{ $priority->value }}" @checked(old('priority', 'sedang') === $priority->value) required>
                                    <label class="btn btn-outline-primary w-100 py-2" for="priority-{{ $priority->value }}">
                                        {{ $priority->label() }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('priority')<div class="text-danger mt-1" style="font-size:.78rem">{{ $message }}</div>@enderror
                        <div class="form-text">Prioritas memengaruhi target SLA. Pilih sesuai dampak kerusakan.</div>
                    </div>

                    <div>
                        <label class="form-label" for="description">Deskripsi <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                  rows="6" placeholder="Ceritakan kondisi rusak, sejak kapan, dan dampaknya terhadap kegiatan..." required>{{ old('description') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Minimal 20 karakter.</div>
                    </div>

                    <div>
                        <label class="form-label" for="photos">Lampiran foto <span class="cc-muted fw-normal">(opsional)</span></label>
                        <label class="cc-upload d-block" for="photos">
                            <i class="bi bi-cloud-arrow-up fs-4 d-block mb-1"></i>
                            <span class="fw-semibold" style="font-size:.85rem">Klik untuk memilih file</span>
                            <div class="form-text mb-0">JPG, PNG, atau PDF · maksimal 3 file · 2 MB per file</div>
                            <div class="mt-2 text-primary" style="font-size:.78rem" data-file-preview></div>
                        </label>
                        <input type="file" id="photos" name="photos[]" class="d-none @error('photos') is-invalid @enderror"
                               accept=".jpg,.jpeg,.png,.pdf" multiple data-file-input="[data-file-preview]">
                        @error('photos')<div class="text-danger mt-1" style="font-size:.78rem">{{ $message }}</div>@enderror
                        @foreach ($errors->get('photos.*') as $messages)
                            @foreach ($messages as $message)
                                <div class="text-danger" style="font-size:.78rem">{{ $message }}</div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
                <div class="cc-card-header border-top border-bottom-0">
                    <a href="{{ route('tickets.index') }}" class="btn btn-soft">Batal</a>
                    <button class="btn btn-primary px-4"><i class="bi bi-send me-1"></i> Kirim Pengaduan</button>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="cc-card mb-4">
                <div class="cc-card-header"><h2 class="cc-card-title">Tips laporan efektif</h2></div>
                <div class="cc-card-body">
                    <div class="d-flex gap-2 mb-3">
                        <i class="bi bi-check-circle-fill text-success mt-1"></i>
                        <div style="font-size:.82rem">Sebutkan lokasi spesifik: gedung, lantai, dan nomor ruang.</div>
                    </div>
                    <div class="d-flex gap-2 mb-3">
                        <i class="bi bi-check-circle-fill text-success mt-1"></i>
                        <div style="font-size:.82rem">Jelaskan dampak: kelas terganggu, praktikum berhenti, atau akses terputus.</div>
                    </div>
                    <div class="d-flex gap-2 mb-3">
                        <i class="bi bi-check-circle-fill text-success mt-1"></i>
                        <div style="font-size:.82rem">Lampirkan foto kondisi terbaru agar teknisi membawa alat yang tepat.</div>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="bi bi-exclamation-triangle-fill text-warning mt-1"></i>
                        <div style="font-size:.82rem">Untuk kondisi berbahaya (percikan api, kebocoran besar), pilih prioritas <strong>Darurat</strong>.</div>
                    </div>
                </div>
            </div>

            <div class="cc-card">
                <div class="cc-card-header"><h2 class="cc-card-title">Setelah dikirim</h2></div>
                <div class="cc-card-body">
                    <div class="cc-timeline">
                        <div class="cc-timeline-item is-active">
                            <div class="fw-semibold" style="font-size:.84rem">Open</div>
                            <div class="cc-muted" style="font-size:.78rem">Tiket menunggu diambil teknisi.</div>
                        </div>
                        <div class="cc-timeline-item">
                            <div class="fw-semibold" style="font-size:.84rem">In Progress</div>
                            <div class="cc-muted" style="font-size:.78rem">Admin menangani dan berkomunikasi lewat komentar.</div>
                        </div>
                        <div class="cc-timeline-item">
                            <div class="fw-semibold" style="font-size:.84rem">Resolved</div>
                            <div class="cc-muted" style="font-size:.78rem">Selesai — Anda bisa memberi rating atau membuka ulang.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
