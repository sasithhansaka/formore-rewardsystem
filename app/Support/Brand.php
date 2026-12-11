<?php

namespace App\Support;

/**
 * Marca de la plataforma, configurable en /admin (Marca y SEO): nombre, eslogan, logo, favicon, imagen para redes y
 * descripción para buscadores. Todo sale de platform_settings; sin valor, se usan los predeterminados.
 */
class Brand
{
    public const DEFAULT_TAGLINE = 'Your customers come back when you reward them.';

    public const DEFAULT_DESCRIPTION = 'Digital loyalty cards in Apple Wallet and Google Wallet: stamps, points, cashback, memberships and more, with no apps to download.';

    /** Color de la barra del navegador (brand-600). */
    public const THEME_COLOR = '#4f46e5';

    /** Redes sociales del perfil de la marca (JSON-LD sameAs y pie del sitio). */
    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'x' => 'X (Twitter)', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'];

    /** Rastreadores de buscadores con IA y de entrenamiento de modelos (robots.txt, ajuste seo_allow_ai). */
    public const AI_CRAWLERS = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'anthropic-ai',
        'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Amazonbot', 'Bytespider', 'meta-externalagent', 'cohere-ai'];

    public static function name(): string
    {
        return platform_name();
    }

    public static function tagline(): string
    {
        return (string) (platform_setting('platform_tagline') ?: __(self::DEFAULT_TAGLINE));
    }

    public static function description(): string
    {
        return (string) (platform_setting('seo_description') ?: __(self::DEFAULT_DESCRIPTION));
    }

    public static function keywords(): ?string
    {
        return platform_setting('seo_keywords') ?: null;
    }

    /** Perfiles configurados: ['instagram' => 'https://…', …]. */
    public static function socialLinks(): array
    {
        return array_filter(array_intersect_key((array) platform_setting('brand_social', []), self::SOCIAL), 'filled');
    }

    public static function allowsAiCrawlers(): bool
    {
        return (bool) platform_setting('seo_allow_ai', true);
    }

    /** URL pública del logo subido, o null (se dibuja la inicial). */
    public static function logoUrl(): ?string
    {
        return self::asset('brand_logo_path');
    }

    /** URL pública del favicon subido, o null (se usa public/favicon.svg). */
    public static function faviconUrl(): ?string
    {
        return self::asset('brand_favicon_path');
    }

    /** Imagen para compartir en redes (Open Graph / Twitter), o null. */
    public static function ogImageUrl(): ?string
    {
        return self::asset('seo_og_image_path');
    }

    /** Imagen para redes: la subida o la predeterminada (public/images/brand/og-default.png). */
    public static function shareImageUrl(): string
    {
        return self::ogImageUrl() ?? asset('images/brand/og-default.png');
    }

    /** Ícono cuadrado (JSON-LD logo, apple-touch-icon): el logo subido o el predeterminado de 512 px. */
    public static function iconUrl(): string
    {
        return self::logoUrl() ?? asset('images/brand/icon-512.png');
    }

    /** JSON para <script type="application/ld+json">: JSON_HEX_TAG impide cerrar el script con "</script>". */
    public static function jsonLd(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private static function asset(string $key): ?string
    {
        $path = platform_setting($key);

        return is_string($path) && $path !== '' ? asset('storage/'.$path) : null;
    }
}
