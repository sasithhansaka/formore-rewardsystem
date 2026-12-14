<x-layouts.admin :title="__('Modules')">
    <x-ui.page-header :title="__('Modules')" :description="__('Add features to Fidelia without changing its code. Turn on the modules you installed, or get new ones in Available modules.')">
        <x-slot:actions>
            <a href="{{ route('admin.modules.install') }}" class="btn-primary"><x-ui.icon name="upload" class="size-4" /> {{ __('Install or update a module') }}</a>
        </x-slot:actions>
    </x-ui.page-header>

    <nav class="mb-6 flex gap-6 border-b border-slate-200" aria-label="{{ __('Modules') }}">
        <a href="{{ route('admin.modules') }}" @class(['tab', 'tab-active' => $tab === 'installed']) @if ($tab === 'installed') aria-current="page" @endif>
            {{ __('Installed modules') }} <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ count($modules) }}</span>
        </a>
        <a href="{{ route('admin.modules', ['tab' => 'available']) }}" @class(['tab', 'tab-active' => $tab === 'available']) @if ($tab === 'available') aria-current="page" @endif>{{ __('Available modules') }}</a>
    </nav>

    @if ($tab === 'installed')
        <section class="card overflow-hidden">
            @forelse ($modules as $module)
                @php($failure = $module['error'] ?? $manager->failure($module['name']))
                <article class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 last:border-0 sm:flex-row sm:items-center">
                    @if ($module['image'] && ! $module['error'])
                        <img src="{{ route('admin.modules.image', $module['name']) }}" alt="" loading="lazy" class="aspect-video w-36 shrink-0 rounded-lg bg-slate-100 object-cover ring-1 ring-slate-200">
                    @else
                        <span class="grid aspect-video w-36 shrink-0 place-items-center rounded-lg bg-gradient-to-br from-brand-600 to-violet-500 text-white/90"><x-ui.icon name="puzzle" class="size-8" /></span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-slate-900">{{ $manager::text($module['title']) }}</h3>
                            @if ($module['error'])
                                <x-ui.badge color="red">{{ __('Invalid') }}</x-ui.badge>
                            @elseif ($failure)
                                <x-ui.badge color="red">{{ __('Did not load') }}</x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">{{ __('Version :version', ['version' => $module['version']]) }}@if ($module['author']) · {{ $module['author'] }}@endif · <span class="font-mono">Modules/{{ $module['name'] }}</span></p>
                        @if ($description = $manager::text($module['description']))<p class="mt-1 text-sm text-slate-600">{{ $description }}</p>@endif
                        @if ($failure)<p class="mt-1 text-sm text-red-700">{{ $failure }}</p>@endif
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        @unless ($module['error'])
                            {{-- Interruptor: al cambiarlo se envía solo. El lector de pantalla lo anuncia con el nombre del módulo. --}}
                            <form method="POST" action="{{ route('admin.modules.status', $module['name']) }}">
                                @csrf @method('PUT')
                                <label class="flex cursor-pointer items-center gap-3">
                                    <span @class(['w-16 text-right text-sm font-medium', 'text-emerald-700' => $module['enabled'], 'text-slate-500' => ! $module['enabled']])>{{ $module['enabled'] ? __('On') : __('Off') }}</span>
                                    <input type="hidden" name="enabled" value="0">
                                    <input type="checkbox" name="enabled" value="1" @checked($module['enabled']) class="peer sr-only" role="switch"
                                           aria-label="{{ $manager::text($module['title']) }}" onchange="this.form.requestSubmit()">
                                    <span aria-hidden="true" class="relative h-6 w-11 shrink-0 rounded-full bg-slate-200 transition peer-checked:bg-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                                </label>
                            </form>
                        @endunless
                        @unless ($module['enabled'])
                            <form method="POST" action="{{ route('admin.modules.destroy', $module['name']) }}"
                                  data-confirm="{{ __('Delete the module :name? Its files are removed; its tables stay in the database.', ['name' => $module['name']]) }}">
                                @csrf @method('DELETE')
                                <button class="btn-secondary px-2.5 text-red-600 hover:text-red-700" aria-label="{{ __('Delete :name', ['name' => $module['name']]) }}"><x-ui.icon name="trash" class="size-4" /></button>
                            </form>
                        @endunless
                    </div>
                </article>
            @empty
                <x-ui.empty icon="puzzle" :title="__('No modules installed yet')" :description="__('Get a module in Available modules, then upload its .zip. Its pages appear in the menu when you turn it on.')">
                    <a href="{{ route('admin.modules', ['tab' => 'available']) }}" class="btn-secondary">{{ __('See available modules') }}</a>
                    <a href="{{ route('admin.modules.install') }}" class="btn-primary"><x-ui.icon name="upload" class="size-4" /> {{ __('Install a module') }}</a>
                </x-ui.empty>
            @endforelse
        </section>
        <p class="mt-3 text-xs text-slate-500">{{ __('Turn a module off to hide it everywhere, in the panels and in the app, without losing its data. Delete it to remove its files; its tables stay in the database.') }}</p>
    @else
        @unless ($catalog['ok'])
            <p class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-600/20">
                {{ __('The list of available modules couldn’t be loaded. Check that this server can connect to the internet, and try again in a few minutes.') }}
            </p>
        @endunless

        @if ($catalog['modules'])
            <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($catalog['modules'] as $item)
                    @php($installed = $item['name'] ? ($modules[$item['name']] ?? null) : null)
                    <article class="card flex flex-col overflow-hidden">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="" loading="lazy" class="aspect-video w-full bg-slate-100 object-cover">
                        @else
                            <span class="grid aspect-video w-full place-items-center bg-gradient-to-br from-brand-600 to-violet-500 text-white/90"><x-ui.icon name="puzzle" class="size-12" /></span>
                        @endif
                        <div class="flex-1 p-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900">{{ $manager::text($item['title']) }}</h3>
                                @if ($installed && $item['version'] && version_compare($item['version'], $installed['version'], '>'))
                                    <x-ui.badge color="amber">{{ __('Version :version available', ['version' => $item['version']]) }}</x-ui.badge>
                                @elseif ($installed)
                                    <x-ui.badge color="green">{{ __('Installed') }}</x-ui.badge>
                                @endif
                            </div>
                            @if ($description = $manager::text($item['description']))<p class="mt-1.5 text-sm text-slate-600">{{ $description }}</p>@endif
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
                            <span class="text-xl font-bold tracking-tight text-slate-900">{{ $item['price'] }}</span>
                            <div class="flex gap-2">
                                <a href="{{ $item['preview'] }}" target="_blank" rel="noopener" class="btn-secondary">{{ __('Preview') }}</a>
                                @if ($item['url'])<a href="{{ $item['url'] }}" target="_blank" rel="noopener" class="btn-primary">{{ __('Purchase') }}</a>@endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="mt-4 text-xs text-slate-500">{{ __('After you buy a module, download its .zip and upload it with Install or update a module.') }}</p>
        @elseif ($catalog['ok'])
            <section class="card">
                <x-ui.empty icon="puzzle" :title="__('New modules are coming soon')" :description="__('Modules that add features to Fidelia will be listed here, ready to buy and install. Meanwhile, see everything Fidelia already does in the live demo.')">
                    <a href="{{ \App\Modules\ModuleCatalog::PREVIEW }}" target="_blank" rel="noopener" class="btn-primary">{{ __('Preview') }}</a>
                </x-ui.empty>
            </section>
        @endif
    @endif
</x-layouts.admin>
