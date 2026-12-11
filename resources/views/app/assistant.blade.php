<x-layouts.app :title="__('AI Assistant')">
    <x-ui.page-header :title="__('AI Assistant')" :description="__('Ask how to do something on the platform or ask for ideas for your program. It answers using the documentation and a summary of your business; it doesn’t change anything in your account.')">
        @if ($messages)
            <x-slot:actions>
                <form method="POST" action="{{ route('app.assistant.reset') }}">@csrf<button class="btn-secondary"><x-ui.icon name="plus" class="size-4" /> {{ __('New conversation') }}</button></form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    <div class="card mx-auto max-w-3xl">
        @if (\App\Assistant\HelpAssistant::demo())
            <p class="rounded-t-2xl border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-xs text-amber-900">{{ __('Demo mode: answers are simulated and no question is sent to the AI.') }}</p>
        @endif
        <div class="space-y-4 p-5" aria-live="polite">
            @forelse ($messages as $m)
                @if ($m['role'] === 'user')
                    <div class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-brand-600 px-4 py-2.5 text-sm whitespace-pre-line text-white">{{ $m['content'] }}</div>
                @else
                    @php $text = \App\Assistant\HelpAssistant::plainText($m['content']); @endphp
                    <div class="max-w-[95%] rounded-2xl rounded-bl-sm bg-slate-100 px-4 py-3 text-sm leading-relaxed text-slate-800 [&_a]:font-medium [&_a]:text-brand-700 [&_a]:underline [&_h1]:font-semibold [&_h2]:font-semibold [&_h3]:font-semibold [&_li]:mt-1 [&_ol]:mt-2 [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_strong]:font-semibold [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-5">
                        {!! \Illuminate\Support\Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                    </div>
                @endif
            @empty
                <div class="py-6 text-center">
                    <p class="font-medium text-slate-900">{{ __('How can I help?') }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ __('For example:') }}</p>
                    <div class="mt-3 flex flex-wrap justify-center gap-2">
                        @foreach ([__('How do I create a 2-for-1 coupon for this weekend?'), __('How do I review a purchase recorded by mistake?'), __('Give me 3 reward ideas for my program'), __('Write a message for customers who haven’t come in for a month')] as $example)
                            <form method="POST" action="{{ route('app.assistant.ask') }}">@csrf<input type="hidden" name="question" value="{{ $example }}"><button class="rounded-full bg-slate-100 px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-200">{{ $example }}</button></form>
                        @endforeach
                    </div>
                </div>
            @endforelse
        </div>

        @if (count($messages) / 2 < $max)
            <form method="POST" action="{{ route('app.assistant.ask') }}" class="border-t border-slate-100 p-4">
                @csrf
                <x-ui.textarea name="question" :label="__('Your question')" rows="2" maxlength="1000" required :placeholder="__('Type your question…')" />
                <div class="mt-3 flex items-center justify-between gap-3">
                    <p class="text-xs text-slate-500">{!! __('It can make mistakes: check the steps in the <a href=":url" target="_blank" class="underline">documentation</a>.', ['url' => e(route('guides'))]) !!}</p>
                    <button class="btn-primary">{{ __('Ask') }}</button>
                </div>
            </form>
        @else
            <p class="border-t border-slate-100 p-4 text-sm text-slate-500">{{ __('This conversation reached its limit. Press “New conversation” to continue.') }}</p>
        @endif
    </div>
</x-layouts.app>
