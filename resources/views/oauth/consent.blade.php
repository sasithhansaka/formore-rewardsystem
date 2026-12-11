{{--
    Consentimiento OAuth del servidor MCP (OAuthController::consent). El nombre de la aplicación lo escribe quien se
    registra: por eso se destaca el dominio al que se entregará el acceso, que sí está verificado.
--}}
<x-layouts.guest :title="__('Connect an AI assistant')">
    <x-slot:intro>{{ __(':client wants to access :business through MCP.', ['client' => $client->name, 'business' => tenant()->name]) }}</x-slot:intro>

    <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200" role="note">
        {!! __('If you approve, access will be given to <strong class="break-all">:destination</strong>.', ['destination' => e($destination)]) !!}
        {{ __('If you do not recognize that site or did not start this connection, deny it.') }}
    </div>

    {{-- La decisión va en campos ocultos: app.js desactiva los botones al enviar y un botón desactivado no envía su valor. --}}
    <form method="POST" action="{{ route('oauth.approve') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="nonce" value="{{ $nonce }}">
        <input type="hidden" name="decision" value="approve">
        <fieldset>
            <legend class="field-label">{{ __('What it will be able to do') }}</legend>
            @foreach ($scopes as $scope => $label)
                <x-ui.checkbox name="abilities[]" :value="$scope" :label="__($label)" :checked="in_array($scope, $checked, true)"
                               :help="str_ends_with($scope, ':write') ? __('Write: records data and transactions (never deletes).') : null" class="mb-2" />
            @endforeach
            @error('abilities')<p class="field-error">{{ $message }}</p>@enderror
        </fieldset>
        <x-ui.select name="days" :label="__('Connection duration')" :options="array_map(fn ($days) => __($days), \App\Http\Controllers\OAuthController::DAYS)" value="90" />
        <p class="text-xs text-slate-500">
            {{ __('It will never be able to delete data, reverse transactions or manage your team. You can revoke the connection whenever you want in Panel → Developers.') }}
        </p>
        <div class="flex flex-wrap gap-3">
            <button class="btn-primary btn-lg">{{ __('Approve') }}</button>
            <button form="oauth-deny" class="btn-secondary btn-lg">{{ __('Deny') }}</button>
        </div>
    </form>
    <form id="oauth-deny" method="POST" action="{{ route('oauth.approve') }}" hidden>
        @csrf
        <input type="hidden" name="nonce" value="{{ $nonce }}">
        <input type="hidden" name="decision" value="deny">
    </form>
</x-layouts.guest>
