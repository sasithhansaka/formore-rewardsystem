<x-layouts.app :title="$user->exists ? __('Edit user') : __('New user')">
    <x-ui.page-header :title="$user->exists ? __('Edit :name', ['name' => $user->name]) : __('New user')" :back="route('app.staff.index')" />
    @php
        // Permisos de cada rol (para precargar las casillas al cambiar el rol) y los que este usuario puede conceder.
        $presets = collect(config('roles.roles'))->map(fn ($r, $key) => (new \App\Models\User)->forceFill(['role' => $key])->abilityList());
        $granted = $user->exists ? $user->abilityList() : $presets['cashier'];
        $mine = auth()->user()->abilityList();
        $abilities = collect(config('roles.abilities'))->when(! tenant()->isAgency(), fn ($c) => $c->except('agency.manage'));
    @endphp
    <form method="POST" action="{{ $user->exists ? route('app.staff.update', $user) : route('app.staff.store') }}" class="card card-body grid max-w-3xl gap-5 sm:grid-cols-2"
          data-role-presets="{{ json_encode($presets) }}">
        @csrf @if ($user->exists) @method('PUT') @endif
        <x-ui.input name="name" :label="__('Name')" :value="$user->name" required />
        <x-ui.input name="email" type="email" :label="__('Email (login username)')" :value="$user->email" required />
        <x-ui.select name="role" :label="__('Role')" :options="collect(config('roles.roles'))->when(auth()->user()->role !== 'owner', fn ($c) => $c->except('owner'))->map(fn ($r) => __($r['label']))" :value="$user->role ?? 'cashier'" />
        <x-ui.input name="password" type="password" :label="$user->exists ? __('New password (optional)') : __('Password (optional)')" autocomplete="new-password" :help="$user->exists ? null : __('If you leave it empty, the user gets an email to create it.')" />
        <fieldset class="sm:col-span-2">
            <legend class="field-label">{{ __('Assigned branches (managers and cashiers)') }}</legend>
            <div class="grid gap-2 sm:grid-cols-3">
                @foreach ($branches as $id => $name)
                    <x-ui.checkbox name="branch_ids[]" :value="$id" :label="$name" :checked="$user->exists && $user->branches->contains('id', $id)" />
                @endforeach
            </div>
        </fieldset>
        <fieldset class="sm:col-span-2">
            <legend class="field-label">{{ __('Permissions') }}</legend>
            <p class="mb-3 text-xs text-slate-500">{{ __('Choosing a role fills in its permissions; tick or untick to give this user exactly what they need. The mobile app shows only what is ticked.') }}</p>
            <p class="mb-3 text-xs font-medium text-slate-600" data-owner-note @if (($user->role ?? 'cashier') !== 'owner') hidden @endif>{{ __('Owners always have every permission.') }}</p>
            <input type="hidden" name="abilities[]" value="">
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($abilities as $ability => $label)
                    <x-ui.checkbox name="abilities[]" :value="$ability" :label="__($label)" :checked="in_array($ability, $granted, true)"
                                   :data-locked="in_array($ability, $mine, true) ? null : '1'" :disabled="! in_array($ability, $mine, true) || ($user->role ?? null) === 'owner'" />
                @endforeach
            </div>
            @error('abilities')<p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
        </fieldset>
        <x-ui.checkbox name="is_active" :label="__('Active user')" :checked="$user->is_active ?? true" class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn-primary">{{ __('Save') }}</button></div>
    </form>
</x-layouts.app>
