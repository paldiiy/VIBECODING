@if (session('success'))
    <div class="alert alert-success border-0 d-flex align-items-start gap-2" style="border-radius:12px">
        <i class="bi bi-check-circle-fill mt-1"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="alert alert-danger border-0 d-flex align-items-start gap-2" style="border-radius:12px">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger border-0" style="border-radius:12px">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <div class="fw-semibold mb-1" style="font-size:.85rem">Periksa kembali isian Anda:</div>
                <ul class="mb-0 ps-3" style="font-size:.82rem">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
