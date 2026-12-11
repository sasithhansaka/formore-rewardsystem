<?php

namespace App\Onboarding;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reglas del formulario de inscripción personalizado (loyalty_programs.config.form_fields): las mismas en el creador
 * del sitio (CardCreator) y en «Reglas» del panel. Una lista vacía usa el formulario estándar.
 */
class EnrollmentForm
{
    public const MAX = 12;

    public const KEY = '/^[a-z][a-z0-9_]{0,29}$/';

    /** Campos con que empieza el formulario personalizado (creador y panel). Etiquetas en inglés: usar defaultFields(). */
    public const DEFAULT_FIELDS = [
        ['key' => 'first_name', 'type' => 'first_name', 'label' => 'First name', 'required' => true, 'unique' => false],
        ['key' => 'last_name', 'type' => 'last_name', 'label' => 'Last name', 'required' => false, 'unique' => false],
        ['key' => 'phone', 'type' => 'phone', 'label' => 'Phone (WhatsApp)', 'required' => true, 'unique' => true],
        ['key' => 'email', 'type' => 'email', 'label' => 'Email', 'required' => false, 'unique' => true],
        ['key' => 'birthday', 'type' => 'birthday', 'label' => 'Date of birth', 'required' => false, 'unique' => false],
    ];

    /** En inglés: el validador no traduce mensajes ni atributos propios, usar messages() y attributes(). */
    public const MESSAGES = ['form_fields.*.key.distinct' => 'Two fields have the same key or the same type.'];

    public const ATTRIBUTES = ['form_fields.*.label' => 'label'];

    /** DEFAULT_FIELDS con las etiquetas en el idioma actual. */
    public static function defaultFields(): array
    {
        return array_map(fn (array $f) => array_replace($f, ['label' => __($f['label'])]), self::DEFAULT_FIELDS);
    }

    public static function messages(): array
    {
        return array_map(fn (string $m) => __($m), self::MESSAGES);
    }

    public static function attributes(): array
    {
        return array_map(fn (string $a) => __($a), self::ATTRIBUTES);
    }

    public static function rules(): array
    {
        return [
            'form_fields' => ['required', 'array', 'min:1', 'max:'.self::MAX],
            'form_fields.*' => ['required', 'array'],
            'form_fields.*.key' => ['required', 'string', 'regex:'.self::KEY, 'distinct'],
            'form_fields.*.type' => ['required', Rule::in(array_keys(CreatorCatalog::FORM_TYPES))],
            'form_fields.*.label' => ['required', 'string', 'max:40'],
            'form_fields.*.required' => ['required', 'boolean'],
            // Se ignora: teléfono y correo siempre identifican al cliente (ver CreatorCatalog::IDENTITY_FORM_TYPES).
            'form_fields.*.unique' => ['sometimes', 'boolean'],
        ];
    }

    /** Reglas que dependen de varios campos: claves estándar, nombre obligatorio y teléfono o correo obligatorio. */
    public static function check(Validator $v, mixed $fields): void
    {
        $fields = collect(is_array($fields) ? $fields : [])->filter(fn ($f) => is_array($f));
        foreach ($fields as $i => $f) {
            $fieldType = $f['type'] ?? null;
            if (in_array($fieldType, CreatorCatalog::STANDARD_FORM_TYPES, true) && ($f['key'] ?? null) !== $fieldType) {
                $v->errors()->add("form_fields.$i.key", __('The key of a standard field must match its type.'));
            }
        }
        if ($fields->isNotEmpty() && ! $fields->contains(fn ($f) => ($f['type'] ?? null) === 'first_name')) {
            $v->errors()->add('form_fields', __('The form must ask for the customer’s name.'));
        }
        if ($fields->isNotEmpty() && ! $fields->contains(fn ($f) => in_array($f['type'] ?? null, CreatorCatalog::IDENTITY_FORM_TYPES, true) && ! empty($f['required']))) {
            $v->errors()->add('form_fields', __('Make the phone or the email required to identify each customer.'));
        }
    }

    /**
     * Claves del panel (el comercio no las escribe): en un campo estándar, su tipo; en los demás se conserva la clave
     * enviada si es válida (así siguen ligadas las respuestas ya guardadas) o se asigna campo_N, como en el creador.
     */
    public static function withKeys(mixed $fields): mixed
    {
        if (! is_array($fields)) {
            return $fields;
        }
        $fields = array_values($fields);
        $custom = fn ($f) => is_array($f) && ! in_array($f['type'] ?? null, CreatorCatalog::STANDARD_FORM_TYPES, true);
        $valid = fn ($key) => is_string($key) && preg_match(self::KEY, $key) && ! in_array($key, CreatorCatalog::STANDARD_FORM_TYPES, true);
        $taken = collect($fields)->filter($custom)->pluck('key')->filter($valid)->all();
        foreach ($fields as $i => $f) {
            if (! is_array($f)) {
                continue;
            }
            if (! $custom($f)) {
                $fields[$i]['key'] = $f['type'];
            } elseif (! $valid($f['key'] ?? null)) {
                for ($n = 1; in_array("campo_$n", $taken, true); $n++);
                $fields[$i]['key'] = $taken[] = "campo_$n";
            }
        }

        return $fields;
    }

    /** Formato guardado en config.form_fields (datos ya validados). */
    public static function normalize(array $fields): array
    {
        return array_values(array_map(fn ($f) => [
            'key' => $f['key'], 'type' => $f['type'], 'label' => $f['label'], 'required' => (bool) $f['required'],
            'unique' => in_array($f['type'], CreatorCatalog::IDENTITY_FORM_TYPES, true),
        ], $fields));
    }
}
