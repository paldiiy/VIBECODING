@props(['sla', 'showPercent' => true])

<span class="cc-badge badge-soft-{{ $sla['badge'] }}" title="Pemakaian waktu SLA: {{ $sla['percent'] }}%">
    <i class="bi bi-clock-history" style="font-size:.68rem"></i>{{ $sla['label'] }}
    @if ($showPercent && $sla['state'] !== 'selesai')
        <span style="opacity:.75">{{ number_format($sla['percent'], 0) }}%</span>
    @endif
</span>
