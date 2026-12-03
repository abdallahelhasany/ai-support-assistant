@props(['value', 'threshold' => null])
@php
    $percent = (int) round(($value ?? 0) * 100);
    $limit = $threshold ?? (int) round(config('assistant.confidence_threshold') * 100);
    $tone = $percent >= $limit ? 'ok' : 'danger';
@endphp
<span class="confidence" title="Retrieval confidence: cosine similarity of the best matching passage">
    <span class="confidence-bar"><span class="confidence-fill {{ $tone }}" style="width: {{ min(100, $percent) }}%"></span></span>
    <span class="confidence-value">{{ $percent }}% confidence</span>
</span>
