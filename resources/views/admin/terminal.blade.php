<x-layouts.admin title="Terminal">
    <x-ui.page-header :title="__('Laravel terminal')" :description="__('Run Artisan commands on the server without SSH, for example after uploading code or changing the .env. Every run is recorded in the audit log.')" />

    <section class="card p-5" data-terminal data-url="{{ route('admin.terminal.run') }}">
        <label for="terminal-command" class="field-label">{{ __('Command') }}</label>
        <input id="terminal-command" type="text" class="field-input font-mono text-sm" value="php artisan migrate:status" spellcheck="false" autocomplete="off" autocapitalize="off"
               maxlength="500" placeholder="{{ __('e.g. :command', ['command' => 'php artisan db:seed --class="Database\Seeders\DatabaseSeeder" --force']) }}" data-terminal-input aria-describedby="terminal-help">
        <p id="terminal-help" class="mt-1.5 text-xs text-slate-500">
            {!! __('Whatever you type here is run; the <code>php artisan</code> prefix is optional and Enter also runs it. Options go with <code>=</code> (<code>--queue=wallet</code>).') !!}
            {!! __('Commands that wipe the database (<code>migrate:fresh</code>, <code>db:wipe</code>…), change the key (<code>key:generate</code>), reveal secrets or never finish (<code>tinker</code>, <code>queue:listen</code>) are blocked.') !!}
        </p>

        <label for="terminal-preset" class="field-label mt-4">{{ __('Common commands') }}</label>
        <select id="terminal-preset" class="field-input font-mono text-sm" data-terminal-preset>
            <option value="">{{ __('Pick one to type it into the field…') }}</option>
            @foreach ($presets as $group => $commands)
                <optgroup label="{{ __($group) }}">
                    @foreach ($commands as $command => $description)
                        <option value="php artisan {{ $command }}" data-description="{{ __($description) }}">php artisan {{ $command }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <p class="mt-1.5 min-h-5 text-xs text-slate-500" data-terminal-hint aria-live="polite"></p>

        <div class="mt-4 flex gap-2">
            <button type="button" class="btn-primary" data-terminal-run>{{ __('Run') }}</button>
            <button type="button" class="btn-secondary" data-terminal-clear>{{ __('Clear') }}</button>
        </div>

        <pre class="mt-4 max-h-[32rem] min-h-[22rem] overflow-y-auto rounded-lg border border-slate-800 bg-[#0d1117] p-4 font-mono text-sm leading-relaxed whitespace-pre-wrap break-words text-[#58ff7e]"
             data-terminal-screen role="log" aria-live="polite" aria-label="{{ __('Terminal output') }}" tabindex="0">{{ __('Laravel terminal ready...') }}</pre>
    </section>

    <p class="mt-6 text-sm text-slate-500">{{ __('Slow commands (migrations, queues) can take up to 2 minutes; do not close the page. To wipe or rebuild the database use SSH or phpMyAdmin: they are blocked here on purpose.') }}</p>
</x-layouts.admin>
