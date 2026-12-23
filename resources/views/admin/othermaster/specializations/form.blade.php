@php
    $editing = isset($specialization);
    $options = [1=>['Active','Can be selected everywhere.'],0=>['Inactive','Hidden from selection, history kept.']];
@endphp
<div class="oel-ui">
    <x-oel.page-header :title="$editing ? 'Edit specialization' : 'Add specialization'"
        :subtitle="$editing ? 'Change the name or status.' : 'Create a new specialization for counsellors and services.'">
        <x-slot:crumb><a href="{{ route('specilization') }}">Specializations</a> › {{ $editing ? 'Edit' : 'Add' }}</x-slot:crumb>
    </x-oel.page-header>
    <x-oel.form-card :action="$editing ? route('update-specilization',$specialization->id) : route('store-specilization')"
        :cancel="route('specilization')" :save="$editing ? 'Save changes' : 'Add specialization'">
        <x-oel.field name="name" label="Name" :required="true" minlength="2" maxlength="60"
            :value="$specialization->name ?? ''" placeholder="e.g. IELTS Trainer" autocomplete="off"
            hint="Shown in counsellor profiles and filters."/>
        <x-oel.radio-cards name="status" label="Status" :value="$specialization->status ?? 1" :options="$options"/>
    </x-oel.form-card>
</div>
