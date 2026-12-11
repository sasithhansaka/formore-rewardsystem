<x-layouts.app :title="$branch->exists ? __('Edit branch') : __('New branch')">
    <x-ui.page-header :title="$branch->exists ? __('Edit :name', ['name' => $branch->name]) : __('New branch')" :back="route('app.branches.index')" />
    <form method="POST" action="{{ $branch->exists ? route('app.branches.update', $branch) : route('app.branches.store') }}" class="card card-body grid max-w-3xl gap-5 sm:grid-cols-2">
        @csrf @if ($branch->exists) @method('PUT') @endif
        <x-ui.input name="name" :label="__('Name')" :value="$branch->name" required />
        <x-ui.input name="code" :label="__('Short code')" :value="$branch->code" required :help="__('Used in the per-branch QR. E.g.: DOWNTOWN')" />
        <x-ui.input name="address" :label="__('Address')" :value="$branch->address" class="sm:col-span-2" />
        <x-ui.input name="city" :label="__('City')" :value="$branch->city" />
        <x-ui.input name="phone" :label="__('Phone')" :value="$branch->phone" />
        <x-ui.input name="latitude" type="number" step="0.0000001" :label="__('Latitude')" :value="$branch->latitude" />
        <x-ui.input name="longitude" type="number" step="0.0000001" :label="__('Longitude')" :value="$branch->longitude" />
        <x-ui.checkbox name="is_active" :label="__('Active branch')" :checked="$branch->exists ? $branch->is_active : true" class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
</x-layouts.app>
