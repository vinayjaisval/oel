@php
    $editing = isset($source);
    $options = [1=>['Active','Mark this source as active.'],0=>['Inactive','Keep this source on file as inactive.']];
@endphp
<div class="oel-ui">
    <x-oel.page-header :title="$editing ? 'Edit source' : 'Add source'"
        :subtitle="$editing ? 'Change the name or status.' : 'Add a way that leads reach you.'">
        <x-slot:crumb><a href="{{ route('source') }}">Sources</a> › {{ $editing ? 'Edit' : 'Add' }}</x-slot:crumb>
    </x-oel.page-header>
    <x-oel.form-card :action="$editing ? route('update-source',$source->id) : route('store-source')"
        :cancel="route('source')" :save="$editing ? 'Save changes' : 'Add source'">
        <x-oel.field name="name" label="Name" :required="true" maxlength="233"
            :value="$source->name ?? ''" placeholder="e.g. Referral" autocomplete="off"/>
        <x-oel.radio-cards name="status" label="Status" :value="$source->status ?? 1" :options="$options"/>
    </x-oel.form-card>
</div>
