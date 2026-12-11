{{-- Página principal. Cada sección vive en su propio parcial (resources/views/landing/sections). --}}
<x-layouts.marketing :title="__('Loyalty cards in Apple Wallet and Google Wallet')">
    @include('landing.sections.hero')
    @include('landing.sections.brands')
    @include('landing.sections.story')
    @include('landing.sections.wallet')
    @include('landing.sections.steps')
    @include('landing.sections.types')
    @include('landing.sections.features')
    @include('landing.sections.creator')
    @include('landing.sections.pricing')
    @include('landing.sections.faq')
</x-layouts.marketing>
