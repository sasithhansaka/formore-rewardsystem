<x-layouts.app :title="__('Edit program')">
    <x-ui.page-header :title="__('Rules: :name', ['name' => $program->name])" :description="__(':type · the program type can’t be changed.', ['type' => __($engine->label())])" :back="route('app.programs.show', $program)" />

    <form method="POST" action="{{ route('app.programs.update', $program) }}" class="grid gap-6 lg:grid-cols-3">
        @csrf @method('PUT')
        <div class="space-y-6 lg:col-span-2">
            <div class="card card-body space-y-5">
                <x-ui.input name="name" :label="__('Program name')" :value="$program->name" required maxlength="80" />
                <x-ui.textarea name="description" :label="__('Short description')" :value="$program->description" :help="__('Shown on the sign-up page and on the back of the pass.')" />
                <x-ui.textarea name="terms" :label="__('Program terms and conditions')" :value="$program->terms" rows="5" />
                <x-ui.checkbox name="enrollment_open" :label="__('Public sign-up open')" :checked="$program->enrollment_open" :help="__('If turned off, no new customers can get the card from the QR or link.')" />
            </div>
            <div class="card card-body space-y-5">
                <h2 class="font-semibold text-slate-900">{{ __('Accumulation rules') }}</h2>
                <p class="text-sm text-slate-500">{{ __('Changes apply to future operations; past transactions keep the rule they were calculated with.') }}</p>
                @include('app.programs._config', ['engine' => $engine, 'program' => $program])
            </div>
            @php
                // Mismas reglas que el creador del sitio (App\Onboarding\EnrollmentForm). Sin formulario propio, el editor parte de los campos sugeridos.
                $savedFields = $program->config['form_fields'] ?? [];
                $customForm = old('form_mode', $savedFields ? 'custom' : 'standard') === 'custom';
                $fieldRows = array_filter((array) old('form_fields', $savedFields ?: \App\Onboarding\EnrollmentForm::DEFAULT_FIELDS), 'is_array');
                $str = fn ($v) => is_scalar($v) ? (string) $v : '';
            @endphp
            <div class="card card-body space-y-4" data-form-fields>
                <div>
                    <h2 class="font-semibold text-slate-900">{{ __('Sign-up form') }}</h2>
                    <p class="text-sm text-slate-500">{{ __('The details the customer fills in to get the card. In both cases they accept the terms and decide whether they want promotions.') }}</p>
                </div>
                <div class="space-y-3">
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="radio" name="form_mode" value="standard" @checked(! $customForm) data-form-mode class="mt-0.5 size-4 border-slate-300 text-brand-600 focus:ring-brand-600">
                        <span>{{ __('Standard form') }}<span class="block text-xs text-slate-500">{{ __('Full name and phone required; email and date of birth optional.') }}</span></span>
                    </label>
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="radio" name="form_mode" value="custom" @checked($customForm) data-form-mode class="mt-0.5 size-4 border-slate-300 text-brand-600 focus:ring-brand-600">
                        <span>{{ __('Custom form') }}<span class="block text-xs text-slate-500">{{ __('Up to :max fields. It must ask for the name, and for the phone or email as required to identify each customer.', ['max' => \App\Onboarding\EnrollmentForm::MAX]) }}</span></span>
                    </label>
                </div>
                <div class="space-y-3" data-form-fields-editor>
                    <div class="space-y-3" data-form-fields-list>
                        @foreach ($fieldRows + ['__i__' => ['key' => '', 'type' => 'text', 'label' => '', 'required' => false]] as $i => $field)
                            @if ($i === '__i__')<template data-form-field-template>@endif
                            <div class="grid gap-2 sm:grid-cols-[1fr_2fr_auto] sm:items-start" data-form-field-row>
                                <input type="hidden" name="form_fields[{{ $i }}][key]" value="{{ $str($field['key'] ?? '') }}">
                                <div>
                                    <label for="ff_{{ $i }}_type" class="sr-only">{{ __('Field type') }}</label>
                                    <select id="ff_{{ $i }}_type" name="form_fields[{{ $i }}][type]" class="field-input" @error("form_fields.$i.type") aria-invalid="true" @enderror>
                                        @foreach (\App\Onboarding\CreatorCatalog::FORM_TYPES as $typeKey => $typeLabel)
                                            <option value="{{ $typeKey }}" @selected($str($field['type'] ?? '') === $typeKey)>{{ __($typeLabel) }}</option>
                                        @endforeach
                                    </select>
                                    @error("form_fields.$i.type")<p class="field-error">{{ $message }}</p>@enderror
                                    @error("form_fields.$i.key")<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="ff_{{ $i }}_label" class="sr-only">{{ __('Label the customer sees') }}</label>
                                    <input id="ff_{{ $i }}_label" name="form_fields[{{ $i }}][label]" value="{{ $str($field['label'] ?? '') }}" maxlength="40" placeholder="{{ __('Label the customer sees') }}" class="field-input" @error("form_fields.$i.label") aria-invalid="true" @enderror>
                                    @error("form_fields.$i.label")<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                <div class="flex items-center gap-3 sm:pt-2">
                                    <label class="flex items-center gap-2 text-sm text-slate-700">
                                        <input type="hidden" name="form_fields[{{ $i }}][required]" value="0">
                                        <input type="checkbox" name="form_fields[{{ $i }}][required]" value="1" @checked(filter_var($field['required'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                                        {{ __('Required') }}
                                    </label>
                                    <button type="button" class="btn-ghost" data-form-field-remove hidden aria-label="{{ __('Remove field') }}"><x-ui.icon name="trash" class="size-4" /></button>
                                </div>
                            </div>
                            @if ($i === '__i__')</template>@endif
                        @endforeach
                    </div>
                    @error('form_fields')<p class="field-error">{{ $message }}</p>@enderror
                    <button type="button" class="btn-secondary" data-form-field-add hidden><x-ui.icon name="plus" class="size-4" /> {{ __('Add field') }}</button>
                    <p class="text-xs text-slate-500">{{ __('Answers to text, number, date or link fields show on the customer profile, under “Form details”.') }}</p>
                </div>
            </div>
        </div>
        <div class="space-y-6">
            @if (in_array($program->type, ['stamps', 'points', 'cashback']))
                <div class="card card-body space-y-5">
                    <h2 class="font-semibold text-slate-900">{{ __('Automatic gifts') }}</h2>
                    <x-ui.input name="welcome_bonus" type="number" min="0" :label="__('Welcome gift')" :value="$program->welcome_bonus" />
                    <x-ui.input name="birthday_bonus" type="number" min="0" :label="__('Birthday gift')" :value="$program->birthday_bonus" />
                </div>
            @endif
            <div class="card card-body"><button class="btn-primary w-full">{{ __('Save changes') }}</button></div>
        </div>
    </form>
</x-layouts.app>
