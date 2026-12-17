@props(['title', 'data'])
<div class="card pad">
    <h2 class="h2 mb-3">{{ $title }}</h2>
    @php $max = max(1, $data->max('count') ?? 0); @endphp
    @forelse($data as $name => $row)
        <div class="mb-2"><div class="flex justify-between text-sm"><span>{{ $name }}</span><span class="muted">{{ $row['count'] }}</span></div>
            <div class="h-2 rounded-full bg-raised"><div class="h-2 rounded-full" style="width: {{ round($row['count'] / $max * 100) }}%; background: {{ $row['color'] }}"></div></div></div>
    @empty
        <p class="muted text-sm">{{ __('Keine Daten.') }}</p>
    @endforelse
</div>
