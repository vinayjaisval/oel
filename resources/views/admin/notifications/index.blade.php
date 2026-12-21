@extends('admin.include.app')
@section('main-content')
    <h1 class="h4">Notifications</h1>
    <div class="list-group mb-3">
        @forelse($items as $item)
            <form action="{{ $item['url'] }}" method="POST">
                @csrf
                <button class="list-group-item list-group-item-action {{ $item['unread'] ? 'fw-bold' : '' }} {{ in_array($item['kind'], ['failed','bounced','student-failed','student-bounced']) ? 'text-danger' : '' }}">
                    {{ $item['title'] }} · {{ $item['context'] }}
                    <small class="float-end">{{ $item['time_label'] }}</small>
                </button>
            </form>
        @empty
            <p>No notifications yet.</p>
        @endforelse
    </div>
    {{ $items->links() }}
@endsection
