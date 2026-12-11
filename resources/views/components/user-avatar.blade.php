@props(['user', 'size' => 'size-9'])
{{-- Foto de perfil del usuario o, sin foto, su inicial. --}}
@if ($url = $user->avatarUrl())
    <img src="{{ $url }}" alt="" {{ $attributes->class([$size, 'shrink-0 rounded-full object-cover']) }}>
@else
    <span aria-hidden="true" {{ $attributes->class([$size, 'grid shrink-0 place-items-center rounded-full font-semibold']) }}>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
