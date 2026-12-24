@extends('admin.include.app')
@section('main-content')
<div class="oel-ui" data-flash="{{ session('success') }}">
    <x-oel.page-header crumb="Settings" title="Sources" subtitle="Manage where leads come from.">
        <x-slot:actions>
            @can('source.create')
                <a class="btn pri" href="{{ route('create-source') }}"><x-oel.icon name="plus"/>Add source</a>
            @endcan
        </x-slot:actions>
    </x-oel.page-header>
    <div class="card" data-list>
        <x-oel.filter-bar>
            <div class="seg" role="group" aria-label="Status">
                @foreach([''=>'All',1=>'Active',0=>'Inactive'] as $key=>$label)
                    <button type="button" data-chip name="status" value="{{ $key }}"
                        aria-pressed="{{ (string)request('status') === (string)$key ? 'true':'false' }}">
                        {{ $label }}<b>{{ $key === '' ? $counts->sum() : $counts->get($key,0) }}</b>
                    </button>
                @endforeach
            </div>
        </x-oel.filter-bar>
        <x-oel.table :empty="$source->isEmpty()" columns="5">
            <x-slot:head>
                <th class="c-x">#</th><th>Name</th><th>Status</th><th>Last updated</th><th class="n">Actions</th>
            </x-slot:head>
            <x-slot:rows>
                @foreach($source as $item)
                    <tr>
                        <td class="c-x">{{ $source->firstItem()+$loop->index }}</td>
                        <td><span class="strong">{{ $item->name }}</span></td>
                        <td>
                            @can('source.update')
                            <x-oel.status-toggle :label="$item->name" :value="$item->status" :url="route('update-source',$item->id)">
                                <input type="hidden" name="_status_only" value="1">
                            </x-oel.status-toggle>
                            @else
                                {{ $item->status ? 'Active' : 'Inactive' }}
                            @endcan
                        </td>
                        <td data-l="Updated">{{ $item->updated_at?->format('d M Y') ?? '—' }}</td>
                        <td class="c-a">
                            <x-oel.row-actions :label="$item->name"
                                :edit="\Illuminate\Support\Facades\Gate::allows('source.update') ? route('edit-source',$item->id) : null"
                                :delete="\Illuminate\Support\Facades\Gate::allows('source.delete') ? route('delete-source',$item->id) : null"/>
                        </td>
                    </tr>
                @endforeach
            </x-slot:rows>
            <x-slot:emptyState>
                <b>No sources found</b><br><br>
                @can('source.create')
                    <a class="btn pri" href="{{ route('create-source') }}"><x-oel.icon name="plus"/>Add source</a>
                @endcan
            </x-slot:emptyState>
        </x-oel.table>
        <x-oel.pagination :items="$source"/>
    </div>
    <x-oel.confirm-delete/>
</div>
@endsection
