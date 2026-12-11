<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Marca y SEO (superadmin): nombre, eslogan, logo, favicon, imagen para redes, textos para buscadores, redes y rastreadores de IA. */
class BrandingController extends Controller
{
    /** Imagen del formulario => clave en platform_settings (ruta en el disco 'public', carpeta brand/). */
    public const IMAGES = ['logo' => 'brand_logo_path', 'favicon' => 'brand_favicon_path', 'og_image' => 'seo_og_image_path'];

    public const TEXTS = ['platform_name', 'platform_tagline', 'seo_description', 'seo_keywords'];

    public function edit()
    {
        return view('admin.branding', [
            'values' => collect(self::TEXTS)->mapWithKeys(fn ($k) => [$k => platform_setting($k)]),
            'social' => Brand::socialLinks(),
            'allowAi' => Brand::allowsAiCrawlers(),
        ]);
    }

    public function update(Request $request)
    {
        // Sin SVG en ninguna imagen (puede llevar scripts): 'mimes' revisa el contenido real del archivo, no su extensión.
        $data = $request->validate([
            'platform_name' => ['required', 'string', 'max:60'],
            'platform_tagline' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:160'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'seo_allow_ai' => ['boolean'],
            'social' => ['nullable', 'array:'.implode(',', array_keys(Brand::SOCIAL))],
            'social.*' => ['nullable', 'url:https', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:min_width=64,min_height=64,max_width=2000,max_height=2000'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,ico', 'max:512', 'dimensions:min_width=32,min_height=32,max_width=1024,max_height=1024,ratio=1'],
            'og_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=600,min_height=315,max_width=4000,max_height=4000'],
            'remove' => ['nullable', 'array'],
            'remove.*' => [Rule::in(array_keys(self::IMAGES))],
        ], [
            'logo.image' => $logoType = __('The logo must be PNG, JPG or WebP (SVG is not accepted).'), 'logo.mimes' => $logoType,
            'favicon.mimes' => __('The favicon must be PNG, ICO, JPG or WebP (SVG is not accepted).'),
            'og_image.image' => $ogType = __('The social image must be PNG, JPG or WebP (SVG is not accepted).'), 'og_image.mimes' => $ogType,
            'logo.dimensions' => __('The logo must be between 64 and 2000 px per side.'),
            'favicon.dimensions' => __('The favicon must be square, 32 to 1024 px per side.'),
            'og_image.dimensions' => __('The social image must be at least 600 × 315 px (1200 × 630 recommended) and at most 4000 px per side.'),
            'social.*.url' => __('The :attribute profile must be an address that starts with https://.'),
        ], [
            'platform_name' => __('platform name'), 'platform_tagline' => __('tagline'), 'seo_description' => __('search engine description'),
            'seo_keywords' => __('keywords'), 'favicon' => 'favicon', 'og_image' => __('social image'),
        ] + collect(Brand::SOCIAL)->mapWithKeys(fn ($label, $key) => ["social.$key" => $label])->all());

        foreach (self::TEXTS as $key) {
            PlatformSetting::put($key, $data[$key] ?? null);
        }
        PlatformSetting::put('seo_allow_ai', $request->boolean('seo_allow_ai'));
        PlatformSetting::put('brand_social', array_filter($data['social'] ?? [], 'filled'));

        // Una imagen nueva reemplaza a la anterior; «Quitar» la borra. El archivo viejo se elimina del disco.
        $images = [];
        foreach (self::IMAGES as $field => $key) {
            $file = $request->file($field);
            if (! $file && ! in_array($field, $data['remove'] ?? [], true)) {
                continue;
            }
            $old = platform_setting($key);
            $path = $file?->storeAs('brand', $field.'-'.Str::random(24).'.'.$file->extension(), 'public');
            abort_if($file && ! $path, 500, __('The image could not be saved.')); // sin borrar la anterior
            PlatformSetting::put($key, $path);
            if (is_string($old) && str_starts_with($old, 'brand/')) {
                Storage::disk('public')->delete($old);
            }
            $images[$field] = $file ? ($old ? 'reemplazada' : 'subida') : 'quitada';
        }

        audit('platform.branding_updated', null, collect($data)->only([...self::TEXTS, 'social'])->all()
            + ['seo_allow_ai' => $request->boolean('seo_allow_ai'), 'images' => $images]);

        \App\Seo\LlmsGenerator::refreshQuietly(); // llms.txt lleva el nombre, la descripción, los planes y el contacto

        return back()->with('success', __('Branding & SEO saved.'));
    }
}
