<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => __('Build your card right here, in just a few minutes.'), 'indexable' => false, 'theme' => '#1A131C'])
    <style>
        #tool-page { font-family: Inter, ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji"; }
        #tool-page .cr { background-color: #1A131C; }
        #tool-page .cr-head h2 { color: #f7eff6 !important; }
        #tool-page .cr-head p { color: #cdbbca !important; }
    </style>
</head>
<body id="tool-page" class="bg-[#1A131C] text-slate-900" style="background-color:#1A131C">
    <header class="flex justify-center px-4 py-5" style="background-color:#1A131C">
        <a href="{{ route('landing') }}" aria-label="For More home" class="inline-flex rounded-lg">
            <img src="{{ asset('images/brand/formore-logo-dark.png') }}" alt="For More" width="180" height="84" class="block h-[84px] w-[180px] max-w-full object-contain">
        </a>
    </header>
    <main>
        @include('landing.sections.creator')
    </main>
</body>
</html>
