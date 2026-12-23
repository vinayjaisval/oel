<div data-list data-accounts="{{ $tab }}">
    <x-oel.page-header crumb="Finance" title="Accounts" subtitle="Collection overview and every invoice, in one place.">
        @if($tab === 'overview')
            <x-slot:actions>
                <form method="get" class="acts" action="{{ route('accounting') }}">
                    <select name="year" class="sel" aria-label="Monthly collection year" data-chart-year>
                        @foreach($years->options() as $option)
                            <option @selected($option==$year)>{{ $option }}</option>
                        @endforeach
                    </select>
                    <button type="submit" name="export" value="csv" class="btn">Export</button>
                </form>
            </x-slot:actions>
        @endif
    </x-oel.page-header>
    <nav class="atabs" aria-label="Accounts">
        @if($overview)
            <a data-period href="{{ route('accounting') }}" @if($tab==='overview') aria-current="page" @endif>Overview</a>
        @endif
        @if($invoices)
            <a data-period href="{{ route('accounting',['tab'=>'invoices']) }}" @if($tab==='invoices') aria-current="page" @endif>
                Invoices <span class="n">{{ $counts->invoices }}</span>
            </a>
            <a data-period href="{{ route('accounting',['tab'=>'invoices','status'=>'due']) }}" @if($tab==='dues') aria-current="page" @endif>
                Dues <span class="n w">{{ $counts->dues }}</span>
            </a>
        @endif
    </nav>
    @if($tab==='overview')
        @include('admin.accounting.index')
    @else
        @include('admin.accounting.student-reviews')
    @endif
</div>
