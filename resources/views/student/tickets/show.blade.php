@extends('layouts.app')

@section('title', $ticket->code)
@section('heading', 'Detail Tiket ' . $ticket->code)
@section('subheading', $ticket->title)

@section('content')
@if ($errors->any())
    <div class="alert alert-danger border-0 d-flex align-items-start gap-2 mb-3" role="alert" style="font-size:.84rem;border-radius:12px">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            <div class="fw-semibold">Aksi belum diproses.</div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<div class="mb-3">
    <a href="{{ route('tickets.index') }}" class="cc-link" style="font-size:.82rem"><i class="bi bi-arrow-left me-1"></i>Kembali ke tiket saya</a>
</div>

<div class="cc-card mb-4">
    <div class="cc-card-body">
        <div class="d-flex flex-wrap justify-content-between gap-3">
            <div style="min-width:0">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="ticket-code" style="font-size:.86rem">{{ $ticket->code }}</span>
                    <x-status-badge :status="$ticket->status" />
                    <x-priority-badge :priority="$ticket->priority" />
                    <x-sla-badge :sla="$sla" />
                </div>
                <h2 class="h5 fw-bold mb-1">{{ $ticket->title }}</h2>
                <div class="cc-muted d-flex flex-wrap gap-3" style="font-size:.78rem">
                    <span><i class="bi bi-tag me-1"></i>{{ $ticket->category->name }} · {{ $ticket->category->group->value }}</span>
                    <span><i class="bi bi-geo-alt me-1"></i>{{ $ticket->location->label() }}</span>
                    <span><i class="bi bi-calendar3 me-1"></i>Dibuat {{ $ticket->created_at->translatedFormat('d F Y, H:i') }}</span>
                </div>
            </div>
            <div class="text-lg-end">
                <div class="cc-muted" style="font-size:.73rem">Ditangani oleh</div>
                @if ($ticket->assignee)
                    <div class="d-flex align-items-center gap-2 justify-content-lg-end mt-1">
                        <x-avatar :user="$ticket->assignee" size="sm" />
                        <span class="fw-semibold" style="font-size:.85rem">{{ $ticket->assignee->name }}</span>
                    </div>
                @else
                    <span class="cc-badge badge-soft-secondary mt-1">Menunggu teknisi</span>
                @endif
            </div>
        </div>

        <div class="cc-divider my-3"></div>

        <div class="row g-3 align-items-center">
            <div class="col-md-5">
                <div class="d-flex justify-content-between mb-1">
                    <span class="cc-muted" style="font-size:.74rem">Pemakaian waktu SLA</span>
                    <span class="fw-semibold" style="font-size:.74rem">{{ number_format($sla['percent'], 0) }}%</span>
                </div>
                <div class="cc-progress">
                    @php
                        $barColor = match ($sla['state']) {
                            'terlambat' => '#dc2626',
                            'hampir_terlambat' => '#f59e0b',
                            'selesai' => '#16a34a',
                            default => '#2563eb',
                        };
                    @endphp
                    <span style="width: {{ min(100, max(3, $sla['percent'])) }}%; background: {{ $barColor }}"></span>
                </div>
            </div>
            <div class="col-md-7">
                <div class="d-flex flex-wrap gap-4 justify-content-md-end">
                    <div>
                        <div class="cc-muted" style="font-size:.72rem">Target diambil</div>
                        <div class="fw-semibold" style="font-size:.8rem">{{ $ticket->response_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="cc-muted" style="font-size:.72rem">Target selesai</div>
                        <div class="fw-semibold" style="font-size:.8rem">{{ $ticket->resolution_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Deskripsi laporan</h2></div>
            <div class="cc-card-body">
                <p class="mb-0" style="white-space:pre-line; font-size:.88rem; line-height:1.65">{{ $ticket->description }}</p>

                @if ($ticket->attachments->isNotEmpty())
                    <div class="cc-divider my-3"></div>
                    <div class="fw-semibold mb-2" style="font-size:.8rem">Lampiran</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($ticket->attachments as $attachment)
                            <a href="{{ route('attachments.download', [$ticket, $attachment]) }}"
                               class="cc-soft-bg d-flex align-items-center gap-2 px-3 py-2 text-decoration-none">
                                <i class="bi {{ $attachment->isImage() ? 'bi-file-earmark-image text-primary' : 'bi-file-earmark-pdf text-danger' }} fs-5"></i>
                                <span>
                                    <span class="d-block text-dark" style="font-size:.78rem">{{ $attachment->original_name }}</span>
                                    <span class="cc-muted" style="font-size:.7rem">{{ $attachment->humanSize() }}</span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if ($ticket->resolution_type)
                    <div class="cc-divider my-3"></div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="fw-semibold" style="font-size:.8rem">Hasil penanganan</span>
                        <span class="cc-badge badge-soft-{{ $ticket->resolution_type->badge() }}">{{ $ticket->resolution_type->label() }}</span>
                    </div>
                    <div class="cc-soft-bg p-3" style="font-size:.83rem">{{ $ticket->resolution_note }}</div>
                @endif

                @if ($ticket->rating)
                    <div class="cc-divider my-3"></div>
                    <div class="fw-semibold mb-1" style="font-size:.8rem">Rating Anda</div>
                    <div class="text-warning">
                        @for ($i = 1; $i <= 5; $i++)
                            <i class="bi {{ $i <= $ticket->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                        @endfor
                        <span class="cc-muted ms-1" style="font-size:.76rem">{{ $ticket->rating }}/5</span>
                    </div>
                    @if ($ticket->review)
                        <div class="cc-muted mt-1" style="font-size:.8rem">"{{ $ticket->review }}"</div>
                    @endif
                @endif
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Diskusi dengan admin</h2>
                <span class="cc-muted" style="font-size:.76rem">{{ $ticket->comments->count() }} komentar</span>
            </div>
            <div class="cc-card-body">
                @forelse ($ticket->comments as $comment)
                    <div class="cc-comment {{ $comment->user->isAdmin() ? 'admin' : '' }}">
                        <x-avatar :user="$comment->user" />
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-semibold" style="font-size:.8rem">{{ $comment->user->name }}</span>
                                @if ($comment->user->isAdmin())
                                    <span class="cc-badge badge-soft-primary">Admin</span>
                                @else
                                    <span class="cc-badge badge-soft-secondary">Pelapor</span>
                                @endif
                                <span class="cc-muted" style="font-size:.7rem">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="cc-comment-body" style="font-size:.84rem">{{ $comment->body }}</div>
                        </div>
                    </div>
                @empty
                    <div class="text-center cc-muted py-4" style="font-size:.84rem">
                        <i class="bi bi-chat-dots d-block mb-1"></i>Belum ada komentar. Gunakan kolom di bawah untuk bertanya.
                    </div>
                @endforelse

                <form method="POST" action="{{ route('tickets.comments.store', $ticket) }}" class="mt-3">
                        @csrf
                        <label class="form-label" for="body">Tulis komentar</label>
                        <textarea class="form-control" id="body" name="body" rows="3" maxlength="2000"
                                  placeholder="Tanyakan progres atau tambahkan informasi..." required>{{ old('body') }}</textarea>
                        @error('body')<div class="text-danger mt-1" style="font-size:.78rem">{{ $message }}</div>@enderror
                        <div class="text-end mt-2">
                            <button class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Kirim</button>
                        </div>
                    </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        @if ($canReopen)
            <div class="cc-card mb-4 border-danger-subtle">
                <div class="cc-card-header"><h2 class="cc-card-title text-danger">Buka ulang tiket</h2></div>
                <div class="cc-card-body">
                    <p class="cc-muted" style="font-size:.8rem">Masalah belum benar-benar selesai? Anda dapat membuka ulang maksimal 3 hari setelah Resolved.</p>
                    <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#reopenModal">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Buka Ulang
                    </button>
                </div>
            </div>
        @endif

        @if ($canRate)
            <div class="cc-card mb-4">
                <div class="cc-card-header"><h2 class="cc-card-title">Nilai layanan</h2></div>
                <div class="cc-card-body">
                    <form method="POST" action="{{ route('tickets.rate', $ticket) }}">
                        @csrf
                        <input type="hidden" name="_form" value="rate">
                        <input type="hidden" name="version" value="{{ $ticket->version }}">
                        <div class="mb-2">
                            <fieldset>
                                <legend class="form-label">Pilih rating <span class="text-danger">*</span></legend>
                                <div class="d-flex gap-1" style="font-size:1.5rem" data-star-rating role="radiogroup" aria-label="Rating 1 sampai 5 bintang">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <label class="text-warning" style="cursor:pointer" aria-label="{{ $i }} bintang">
                                            <input type="radio" name="rating" value="{{ $i }}" class="d-none"
                                                   @checked(old('_form') === 'rate' && (int) old('rating') === $i) required>
                                            <i class="bi bi-star" aria-hidden="true"></i>
                                        </label>
                                    @endfor
                                </div>
                            </fieldset>
                        </div>
                        <div class="form-text mb-2">Pilih bintang 1&ndash;5. Klik bintang kelima untuk nilai tertinggi.</div>
                        @error('rating')<div class="text-danger mb-2" style="font-size:.78rem">{{ $message }}</div>@enderror
                        <textarea name="review" class="form-control mb-2" rows="2" maxlength="1000" placeholder="Ulasan singkat (opsional)">{{ old('_form') === 'rate' ? old('review') : '' }}</textarea>
                        @error('review')<div class="text-danger mb-2" style="font-size:.78rem">{{ $message }}</div>@enderror
                        <button class="btn btn-primary w-100 btn-sm">Kirim rating</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Timeline penanganan</h2></div>
            <div class="cc-card-body">
                <div class="cc-timeline">
                    @foreach ($ticket->histories as $history)
                        <div class="cc-timeline-item {{ $loop->first ? 'is-active' : '' }}">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-semibold" style="font-size:.8rem">{{ $history->actionLabel() }}</span>
                                @if ($history->from_status && $history->from_status !== $history->to_status)
                                    <span class="cc-badge badge-soft-secondary" style="font-size:.65rem">{{ $history->from_status }} → {{ $history->to_status }}</span>
                                @endif
                            </div>
                            <div class="cc-muted" style="font-size:.74rem">{{ $history->created_at->translatedFormat('d M Y, H:i') }}</div>
                            @if ($history->note)
                                <div class="mt-1" style="font-size:.78rem; line-height:1.45">{{ $history->note }}</div>
                            @endif
                            <div class="cc-muted" style="font-size:.7rem">oleh {{ $history->user?->name ?? 'Sistem' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Informasi tiket</h2></div>
            <div class="cc-card-body">
                <dl class="row mb-0" style="font-size:.8rem">
                    <dt class="col-5 cc-muted fw-normal">Pelapor</dt><dd class="col-7">{{ $ticket->reporter->name }}</dd>
                    <dt class="col-5 cc-muted fw-normal">NIM</dt><dd class="col-7">{{ $ticket->reporter->nim }}</dd>
                    <dt class="col-5 cc-muted fw-normal">Versi</dt><dd class="col-7">v{{ $ticket->version }}</dd>
                    <dt class="col-5 cc-muted fw-normal">Respons</dt>
                    <dd class="col-7">{{ $ticket->responded_at?->translatedFormat('d M Y, H:i') ?? 'Belum' }}</dd>
                    <dt class="col-5 cc-muted fw-normal">Selesai</dt>
                    <dd class="col-7">{{ $ticket->resolved_at?->translatedFormat('d M Y, H:i') ?? 'Belum' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

@if ($canReopen)
    <div class="modal fade" id="reopenModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('tickets.reopen', $ticket) }}" style="border-radius:16px">
                @csrf
                <input type="hidden" name="_form" value="reopen">
                <input type="hidden" name="version" value="{{ $ticket->version }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Buka ulang {{ $ticket->code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="reason">Alasan membuka ulang <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="4" minlength="10" required
                              placeholder="Contoh: AC kembali mati setelah satu jam, masalah belum tuntas.">{{ old('_form') === 'reopen' ? old('reason') : '' }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Target SLA akan dihitung ulang dari waktu pembukaan ulang.</div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-danger">Buka ulang tiket</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (@json(old('_form')) !== 'reopen') return;

    const modal = document.getElementById('reopenModal');
    if (modal) new bootstrap.Modal(modal).show();
});
</script>
@endpush
