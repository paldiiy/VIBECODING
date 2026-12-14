@extends('layouts.app')

@section('title', $ticket->code)
@section('heading', 'Tangani Tiket ' . $ticket->code)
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

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('admin.tickets.index') }}" class="cc-link" style="font-size:.82rem"><i class="bi bi-arrow-left me-1"></i>Kembali ke antrean</a>
    <div class="d-flex align-items-center gap-2">
        <span class="cc-badge badge-soft-dark"><i class="bi bi-layers"></i> Versi {{ $ticket->version }}</span>
        @if ($responseBreached)
            <span class="cc-badge badge-soft-danger"><i class="bi bi-alarm"></i> Respons terlambat</span>
        @endif
    </div>
</div>

{{-- Peringatan optimistic locking --}}
<div class="cc-soft-bg px-3 py-2 mb-3 d-flex align-items-start gap-2">
    <i class="bi bi-shield-lock mt-1" style="color:var(--cc-primary)"></i>
    <div class="cc-muted" style="font-size:.76rem">
        Semua aksi memakai <strong>optimistic locking</strong>: formulir ini membawa versi <strong>v{{ $ticket->version }}</strong>.
        Jika admin lain menyimpan lebih dulu, permintaan Anda ditolak <strong>409 Conflict</strong> dan data tidak berubah — muat ulang halaman untuk melihat versi terbaru.
    </div>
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
                    <span><i class="bi bi-person me-1"></i>{{ $ticket->reporter->name }} ({{ $ticket->reporter->nim }})</span>
                    <span><i class="bi bi-tag me-1"></i>{{ $ticket->category->name }}</span>
                    <span><i class="bi bi-geo-alt me-1"></i>{{ $ticket->location->label() }}</span>
                    <span><i class="bi bi-calendar3 me-1"></i>{{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
            </div>
            <div class="text-lg-end">
                <div class="cc-muted" style="font-size:.73rem">Penangani</div>
                @if ($ticket->assignee)
                    <div class="d-flex align-items-center gap-2 justify-content-lg-end mt-1">
                        <x-avatar :user="$ticket->assignee" size="sm" />
                        <span class="fw-semibold" style="font-size:.85rem">{{ $ticket->assignee->name }}</span>
                    </div>
                @else
                    <span class="cc-badge badge-soft-danger mt-1">Belum diambil</span>
                @endif
            </div>
        </div>

        <div class="cc-divider my-3"></div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="d-flex justify-content-between mb-1">
                    <span class="cc-muted" style="font-size:.74rem">Pemakaian waktu SLA</span>
                    <span class="fw-semibold" style="font-size:.74rem">{{ number_format($sla['percent'], 0) }}%</span>
                </div>
                <div class="cc-progress">
                    @php($barColor = match ($sla['state']) { 'terlambat' => '#dc2626', 'hampir_terlambat' => '#f59e0b', 'selesai' => '#16a34a', default => '#2563eb' })
                    <span style="width: {{ min(100, max(3, $sla['percent'])) }}%; background: {{ $barColor }}"></span>
                </div>
            </div>
            <div class="col-md-8">
                <div class="d-flex flex-wrap gap-4 justify-content-md-end">
                    <div>
                        <div class="cc-muted" style="font-size:.72rem">Target diambil</div>
                        <div class="fw-semibold {{ $responseBreached ? 'text-danger' : '' }}" style="font-size:.8rem">
                            {{ $ticket->response_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <div class="cc-muted" style="font-size:.72rem">Target selesai</div>
                        <div class="fw-semibold {{ $ticket->isOverdue() ? 'text-danger' : '' }}" style="font-size:.8rem">
                            {{ $ticket->resolution_due_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Laporan pelapor</h2></div>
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
                        <span class="cc-muted" style="font-size:.74rem">{{ $ticket->resolved_at?->translatedFormat('d M Y, H:i') }}</span>
                    </div>
                    <div class="cc-soft-bg p-3" style="font-size:.83rem">{{ $ticket->resolution_note }}</div>
                @endif
            </div>
        </div>

        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Diskusi</h2>
                <span class="cc-muted" style="font-size:.76rem">{{ $ticket->comments->count() }} komentar</span>
            </div>
            <div class="cc-card-body">
                @forelse ($ticket->comments as $comment)
                    <div class="cc-comment {{ $comment->user->isAdmin() ? 'admin' : '' }}">
                        <x-avatar :user="$comment->user" />
                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-semibold" style="font-size:.8rem">{{ $comment->user->name }}</span>
                                <span class="cc-badge badge-soft-{{ $comment->user->isAdmin() ? 'primary' : 'secondary' }}">
                                    {{ $comment->user->isAdmin() ? 'Admin' : 'Pelapor' }}
                                </span>
                                <span class="cc-muted" style="font-size:.7rem">{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <div class="cc-comment-body" style="font-size:.84rem">{{ $comment->body }}</div>
                        </div>
                    </div>
                @empty
                    <div class="cc-muted text-center py-3" style="font-size:.84rem">Belum ada komentar.</div>
                @endforelse

                <form method="POST" action="{{ route('admin.tickets.comments.store', $ticket) }}" class="mt-3">
                        @csrf
                        <label class="form-label" for="admin-comment-body">Balas pelapor</label>
                        <textarea class="form-control" id="admin-comment-body" name="body" rows="3" maxlength="2000" placeholder="Balas pelapor..." required>{{ old('body') }}</textarea>
                        @error('body')<div class="text-danger mt-1" style="font-size:.78rem">{{ $message }}</div>@enderror
                        <div class="text-end mt-2"><button class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i> Kirim</button></div>
                    </form>
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Audit trail tiket</h2></div>
            <div class="cc-card-body">
                <div class="cc-timeline">
                    @foreach ($ticket->histories as $history)
                        <div class="cc-timeline-item {{ $loop->first ? 'is-active' : '' }}">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="cc-badge badge-soft-{{ $history->badge() }}">{{ $history->actionLabel() }}</span>
                                @if ($history->from_version !== null)
                                    <span class="cc-muted" style="font-size:.7rem">v{{ $history->from_version }} → v{{ $history->to_version }}</span>
                                @endif
                            </div>
                            <div class="cc-muted" style="font-size:.74rem">
                                {{ $history->created_at->translatedFormat('d M Y, H:i') }} · {{ $history->user?->name ?? 'Sistem' }}
                                @if ($history->ip_address) · IP {{ $history->ip_address }} @endif
                            </div>
                            @if ($history->note)
                                <div class="mt-1" style="font-size:.8rem; line-height:1.45">{{ $history->note }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Aksi tiket</h2></div>
            <div class="cc-card-body vstack gap-2">
                @if ($ticket->status->value === 'open')
                    <form method="POST" action="{{ route('admin.tickets.claim', $ticket) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $ticket->version }}">
                        <button class="btn btn-primary w-100"><i class="bi bi-hand-index-thumb me-1"></i> Ambil tiket</button>
                    </form>
                    <div class="form-text mb-0">Setelah diambil, status berubah menjadi In Progress dan Anda tercatat sebagai penangani.</div>
                @endif

                @if ($ticket->status->value === 'in_progress')
                    @if ($ticket->assignee_id === auth()->id())
                        <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#resolveModal">
                            <i class="bi bi-check2-circle me-1"></i> Selesaikan / tolak
                        </button>
                        <button class="btn btn-outline-danger w-100" data-bs-toggle="modal" data-bs-target="#releaseModal">
                            <i class="bi bi-arrow-return-left me-1"></i> Lepas tiket
                        </button>
                    @else
                        <div class="cc-soft-bg p-2 cc-muted" style="font-size:.78rem">
                            Tiket ini dipegang {{ $ticket->assignee?->name ?? 'admin lain' }}. Anda dapat mengambil alih lewat alihkan.
                        </div>
                    @endif

                    <button class="btn btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#transferModal">
                        <i class="bi bi-arrow-left-right me-1"></i> Alihkan ke admin lain
                    </button>
                @endif

                @if ($ticket->status->value === 'resolved')
                    <div class="cc-soft-bg p-3">
                        <div class="fw-semibold mb-1" style="font-size:.82rem"><i class="bi bi-check-circle text-success me-1"></i>Tiket sudah selesai</div>
                        <div class="cc-muted" style="font-size:.78rem">Pelapor masih dapat membuka ulang maksimal 3 hari setelah penyelesaian.</div>
                    </div>
                @endif
            </div>
        </div>

        @if ($ticket->status->value !== 'resolved')
            <div class="cc-card mb-4">
                <div class="cc-card-header"><h2 class="cc-card-title">Ubah prioritas</h2></div>
                <div class="cc-card-body">
                    <form method="POST" action="{{ route('admin.tickets.priority', $ticket) }}">
                        @csrf
                        <input type="hidden" name="_form" value="priority">
                        <input type="hidden" name="version" value="{{ $ticket->version }}">
                        <label class="form-label" for="priority">Prioritas saat ini: {{ $ticket->priority->label() }}</label>
                        <select name="priority" id="priority" class="form-select mb-2 @error('priority') is-invalid @enderror" required>
                            @foreach (\App\Enums\Priority::cases() as $priority)
                                <option value="{{ $priority->value }}" @selected(old('_form') === 'priority' ? old('priority') === $priority->value : $ticket->priority === $priority)>{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                        @error('priority')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <button class="btn btn-soft w-100 btn-sm">Simpan &amp; hitung ulang SLA</button>
                        <div class="form-text mt-2">Target SLA dihitung ulang dan perubahan dicatat di audit trail.</div>
                    </form>
                </div>
            </div>
        @endif

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Informasi</h2></div>
            <div class="cc-card-body">
                <dl class="row mb-0" style="font-size:.8rem">
                    <dt class="col-6 cc-muted fw-normal">Pelapor</dt><dd class="col-6">{{ $ticket->reporter->name }}</dd>
                    <dt class="col-6 cc-muted fw-normal">Email</dt><dd class="col-6 text-break">{{ $ticket->reporter->email }}</dd>
                    <dt class="col-6 cc-muted fw-normal">Respons</dt>
                    <dd class="col-6">{{ $ticket->responded_at?->translatedFormat('d M H:i') ?? 'Belum' }}</dd>
                    <dt class="col-6 cc-muted fw-normal">Diverifikasi</dt>
                    <dd class="col-6">{{ $ticket->resolved_at?->translatedFormat('d M H:i') ?? 'Belum' }}</dd>
                    <dt class="col-6 cc-muted fw-normal">Rating</dt>
                    <dd class="col-6">{{ $ticket->rating ? $ticket->rating.'/5' : 'Belum dinilai' }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>

@if ($ticket->status->value === 'in_progress' && $ticket->assignee_id === auth()->id())
    <div class="modal fade" id="resolveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.tickets.resolve', $ticket) }}" style="border-radius:16px">
                @csrf
                <input type="hidden" name="_form" value="resolve">
                <input type="hidden" name="version" value="{{ $ticket->version }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Selesaikan {{ $ticket->code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Hasil penanganan</label>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="resolution_type" id="type-repaired" value="repaired"
                                   @checked(old('_form') === 'resolve' ? old('resolution_type', 'repaired') === 'repaired' : true)>
                            <label class="btn btn-outline-success w-100" for="type-repaired"><i class="bi bi-tools me-1"></i> Diperbaiki</label>
                        </div>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="resolution_type" id="type-rejected" value="rejected"
                                   @checked(old('_form') === 'resolve' && old('resolution_type') === 'rejected')>
                            <label class="btn btn-outline-secondary w-100" for="type-rejected"><i class="bi bi-x-circle me-1"></i> Ditolak</label>
                        </div>
                    </div>
                    @error('resolution_type')<div class="text-danger mb-2" style="font-size:.78rem">{{ $message }}</div>@enderror
                    <label class="form-label" for="note">Catatan penyelesaian <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="4" minlength="10" required
                              placeholder="Tindakan yang dilakukan, komponen yang diganti, atau alasan penolakan...">{{ old('_form') === 'resolve' ? old('note') : '' }}</textarea>
                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-success">Simpan hasil</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="releaseModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.tickets.release', $ticket) }}" style="border-radius:16px">
                @csrf
                <input type="hidden" name="_form" value="release">
                <input type="hidden" name="version" value="{{ $ticket->version }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Lepas {{ $ticket->code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="cc-muted" style="font-size:.82rem">Tiket kembali ke status Open dan masuk antrean. Alasan wajib dicatat di audit trail.</p>
                    <label class="form-label" for="release-reason">Alasan melepas <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('reason') is-invalid @enderror" id="release-reason" name="reason" rows="3" minlength="10" required
                              placeholder="Contoh: membutuhkan alat khusus yang belum tersedia.">{{ old('_form') === 'release' ? old('reason') : '' }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-danger">Lepas tiket</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if ($ticket->status->value === 'in_progress')
    <div class="modal fade" id="transferModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0" method="POST" action="{{ route('admin.tickets.transfer', $ticket) }}" style="border-radius:16px">
                @csrf
                <input type="hidden" name="_form" value="transfer">
                <input type="hidden" name="version" value="{{ $ticket->version }}">
                <div class="modal-header border-0">
                    <h5 class="modal-title" style="font-size:1rem">Alihkan {{ $ticket->code }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="assignee_id">Admin tujuan <span class="text-danger">*</span></label>
                    <select class="form-select mb-3 @error('assignee_id') is-invalid @enderror" id="assignee_id" name="assignee_id" required>
                        <option value="">Pilih admin</option>
                        @foreach ($admins as $admin)
                            @continue($admin->id === auth()->id())
                            <option value="{{ $admin->id }}" @selected(old('_form') === 'transfer' && (int) old('assignee_id') === $admin->id)>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                    @error('assignee_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    <label class="form-label" for="transfer-reason">Alasan mengalihkan <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('reason') is-invalid @enderror" id="transfer-reason" name="reason" rows="3" minlength="10" required
                              placeholder="Contoh: penanganan membutuhkan akses jaringan, bukan listrik.">{{ old('_form') === 'transfer' ? old('reason') : '' }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary">Alihkan tiket</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const submitted = @json(old('_form'));
    const modals = { resolve: 'resolveModal', release: 'releaseModal', transfer: 'transferModal' };
    const target = modals[submitted];

    if (!target) return;

    const element = document.getElementById(target);
    if (element) new bootstrap.Modal(element).show();
});
</script>
@endpush
