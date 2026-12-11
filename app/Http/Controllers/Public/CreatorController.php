<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Onboarding\CardCreator;
use App\Onboarding\CreatorCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creador de tarjetas del sitio público (sección #crear): verificación previa y alta de la cuenta con su tarjeta. */
class CreatorController extends Controller
{
    /** Antes de crear la cuenta: ¿el correo está libre y el teléfono tiene el formato del país? */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'country' => ['required', Rule::in(array_keys(CreatorCatalog::countries()))],
        ]);
        $email = Str::lower(trim($data['email']));
        $emailValid = Validator::make(['email' => $email], ['email' => 'email'])->passes();
        $available = $emailValid && ! User::withoutGlobalScopes()->where('email', $email)->exists();
        $phoneValid = CardCreator::phone($data['phone'], $data['country']) !== null;

        return response()->json([
            'email_available' => $available,
            'phone_valid' => $phoneValid,
            'errors' => array_filter([
                'account.email' => match (true) {
                    ! $emailValid => __('Enter a valid email.'),
                    ! $available => __('An account with that email already exists. Log in or use another email.'),
                    default => null,
                },
                'account.phone' => $phoneValid ? null : __("The phone number doesn't match the format of the selected country."),
            ]),
        ]);
    }

    /** Multipart: «draft» (JSON del asistente) + password + password_confirmation + logo/icon/strip opcionales. */
    public function store(Request $request, CardCreator $creator): JsonResponse
    {
        $request->validate(['draft' => ['required', 'string', 'max:100000']]);
        $draft = json_decode($request->input('draft'), true, 32);
        if (! is_array($draft)) {
            throw ValidationException::withMessages(['draft' => __("We couldn't read your card. Reload the page and try again.")]);
        }

        $files = collect(CardCreator::IMAGES)->mapWithKeys(fn ($kind) => [$kind => $request->file($kind)])->all();
        $data = $creator->validate(array_merge($draft, $request->only('password', 'password_confirmation')), $files);
        [, $user, $program] = $creator->create($data, $files);

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'redirect' => route('app.programs.show', $program),
            'card_url' => route('app.programs.share', $program),
        ], 201);
    }
}
