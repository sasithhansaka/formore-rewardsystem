<?php

namespace App\Actions\Fortify;

use App\Billing\TenantProvisioner;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/** Registro de un comercio: empresa + suscripción de prueba + propietario + sucursal principal. */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(private TenantProvisioner $provisioner) {}

    public function create(array $input): User
    {
        Validator::make($input, [
            'business_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'terms' => ['accepted'],
        ], [], ['business_name' => __('name of the business'), 'terms' => __('terms of service')])->validate();

        [, $user] = $this->provisioner->provision(
            ['name' => $input['business_name'], 'email' => $input['email']],
            ['name' => $input['name'], 'email' => $input['email'], 'password' => $input['password']],
        );

        return $user;
    }
}
