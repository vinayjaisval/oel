<div class="meter">
    <div class="meter-label"><span>{{ $label ?? 'Profile complete' }}</span><b>{{ $percent }}%</b></div>
    <div class="bar" role="progressbar" aria-label="{{ $label ?? 'Profile complete' }}" aria-valuenow="{{ $percent }}">
        <i style="width: {{ $percent }}%"></i>
    </div>
</div>
