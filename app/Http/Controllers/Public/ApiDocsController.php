<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\WebhookEndpoint;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;
use UnexpectedValueException;

/**
 * Documentación de la API al estilo ReDoc, generada desde public/docs/openapi.json (fuente única).
 * Renderizador genérico de OpenAPI 3.0: etiquetas, operaciones, parámetros, cuerpos, respuestas, $ref, allOf/oneOf,
 * enums, nullable y ejemplos. Los ejemplos que faltan se generan de forma determinista desde el esquema.
 * La ruta del archivo se puede cambiar con config('api-docs.spec') (las pruebas usan un archivo temporal).
 */
class ApiDocsController extends Controller implements HasMiddleware
{
    private const METHODS = ['get', 'post', 'put', 'patch', 'delete', 'head', 'options', 'trace'];

    private const MAX_DEPTH = 4;

    /**
     * Desde esta profundidad, un $ref a components/schemas no se vuelve a expandir: enlaza a su sección en «Esquemas»
     * (donde cada esquema se dibuja una sola vez). Las operaciones muestran sus campos de primer nivel; un cuerpo o
     * respuesta que es en sí un $ref muestra los campos de ese esquema.
     */
    private const LINK_DEPTH = 1;

    private const JSON = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    private array $spec = [];

    /** Ids de los ejemplos ya dibujados en la página (ver shared()). */
    private array $drawn = [];

    /** Página pública y pesada: limitada por IP. */
    public static function middleware(): array
    {
        return [new Middleware('throttle:60,1')];
    }

    public function __invoke(): Response
    {
        // El español vive en openapi.es.json; /docs/openapi.json sigue siendo la especificación pública en inglés.
        $es = app()->getLocale() === 'es' && is_file(public_path('docs/openapi.es.json'));
        $path = (string) config('api-docs.spec', public_path($es ? 'docs/openapi.es.json' : 'docs/openapi.json'));
        $docs = null;
        $error = null;

        try {
            $docs = $this->load($path);
        } catch (UnexpectedValueException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            report($e);
            $error = __('The specification has a structure we could not interpret.');
        }

        return response(self::squish(view('docs.api', [
            'docs' => $docs,
            'error' => $error,
            'specUrl' => asset('docs/openapi.json'),
            'baseUrl' => $docs['baseUrl'] ?? url('/api/v1'),
            'abilities' => ApiKey::ABILITIES,
            'events' => WebhookEndpoint::EVENTS,
            'mcpTools' => \App\Http\Controllers\Api\McpController::TOOLS,
            'samples' => $this->introSamples($docs),
        ])->render()));
    }

    /**
     * La sangría de los parciales anidados pesaba más de 1 MB: cada tramo de espacios se reduce a uno (igual para el
     * navegador), salvo dentro de <pre>, <script> y <textarea>, donde el espacio cuenta.
     */
    private static function squish(string $html): string
    {
        return preg_replace_callback('/<(pre|script|textarea)\b.*?<\/\1>|\s{2,}/s', fn ($m) => $m[0][0] === '<' ? $m[0] : ' ', $html) ?? $html;
    }

    /**
     * Lee, valida y convierte la especificación. Se guarda en caché el HTML ya renderizado de las operaciones (sin datos
     * de sesión) y un índice liviano para el menú lateral y la introducción.
     */
    private function load(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new UnexpectedValueException(__('We could not find the OpenAPI specification file.'));
        }

        // La clave cambia si cambia el archivo, este renderizador o sus vistas (despliegue), el dominio (URL base) o el idioma.
        $views = max(array_map('filemtime', glob(resource_path('views/docs/partials/*.blade.php')) ?: [__FILE__]));
        $key = 'api-docs:'.md5($path.'|'.filemtime($path).'|'.filesize($path).'|'.filemtime(__FILE__).'|'.$views.'|'.url('/').'|'.app()->getLocale());

        return Cache::remember($key, now()->addDay(), function () use ($path) {
            $spec = json_decode((string) file_get_contents($path), true);
            if (! is_array($spec) || ! is_array($spec['paths'] ?? null)) {
                throw new UnexpectedValueException(__('The OpenAPI specification file is not valid JSON.'));
            }

            $docs = $this->build($spec);
            $docs['html'] = self::squish(view('docs.partials.operations', ['tags' => $docs['tags'], 'schemas' => $docs['schemas']])->render());
            $docs['tags'] = array_map(fn ($tag) => [
                'operations' => array_map(fn ($op) => Arr::only($op, ['id', 'method', 'path', 'summary', 'deprecated', 'curl']), $tag['operations']),
            ] + $tag, $docs['tags']);
            $docs['schemas'] = array_map(fn ($schema) => Arr::only($schema, ['id', 'name']), $docs['schemas']);

            return $docs;
        });
    }

    private function build(array $spec): array
    {
        $this->spec = $spec;
        $server = (string) ($spec['servers'][0]['url'] ?? '/api/v1');
        $baseUrl = rtrim(Str::startsWith($server, ['http://', 'https://']) ? $server : url($server), '/');

        $tags = [];
        foreach ($spec['tags'] ?? [] as $tag) {
            if (is_array($tag) && isset($tag['name'])) {
                $tags[$tag['name']] = $this->tag((string) $tag['name'], $tag);
            }
        }

        $ids = [];
        foreach ($spec['paths'] as $path => $item) {
            $item = $this->deref($item);
            if (! is_array($item)) {
                continue;
            }
            foreach (self::METHODS as $method) {
                if (! is_array($item[$method] ?? null)) {
                    continue;
                }
                $op = $this->operation($method, (string) $path, $item[$method], $item, $baseUrl);
                $opTags = array_filter((array) ($item[$method]['tags'] ?? []), 'is_string') ?: [$this->fallbackTag((string) $path)];
                foreach ($opTags as $tagName) {
                    $tags[$tagName] ??= $this->tag($tagName);
                    $id = $tags[$tagName]['id'].'/operation/'.$op['key'];
                    $ids[$id] = ($ids[$id] ?? 0) + 1;
                    $tags[$tagName]['operations'][] = ['id' => $ids[$id] > 1 ? $id.'-'.$ids[$id] : $id] + $op;
                }
            }
        }

        // Cada esquema de components una sola vez: se ven sus campos y sus $ref anidados son enlaces a su propia sección.
        $schemas = [];
        foreach (array_keys((array) ($spec['components']['schemas'] ?? [])) as $name) {
            $schema = $this->schema(['$ref' => '#/components/schemas/'.strtr((string) $name, ['~' => '~0', '/' => '~1'])]);
            $schemas[] = [
                'id' => 'schema/'.$name,
                'name' => (string) $name,
                'type' => $schema ? $this->typeLabel($schema) : null,
                'description' => $this->markdown($schema['description'] ?? ''),
                'nodes' => $this->children($schema, [], self::LINK_DEPTH - 1, 'schema'),
            ];
        }

        return [
            'title' => (string) ($spec['info']['title'] ?? 'API'),
            'version' => isset($spec['info']['version']) ? (string) $spec['info']['version'] : null,
            'description' => $this->markdown($spec['info']['description'] ?? ''),
            'baseUrl' => $baseUrl,
            'tags' => array_values($tags),
            'schemas' => $schemas,
        ];
    }

    /** Nombre del esquema de components (o el de los elementos de un array) al que se puede enlazar. */
    private function refOf(array $schema): ?string
    {
        if ($this->type($schema) === 'array') {
            $schema = $this->schema($schema['items'] ?? []);
        }
        $ref = $schema['x-ref'] ?? null;

        return is_string($ref) && isset($this->spec['components']['schemas'][$ref]) ? $ref : null;
    }

    /** Esquemas enlazables de una respuesta: el suyo, o los de cada variante de un oneOf/anyOf hecho solo de $ref. */
    private function refsOf(array $schema): array
    {
        if ($ref = $this->refOf($schema)) {
            return [$ref];
        }
        $variants = (array) ($schema['oneOf'] ?? $schema['anyOf'] ?? []);
        $refs = array_map(fn ($variant) => $this->refOf($this->schema($variant)), $variants);

        return in_array(null, $refs, true) ? [] : array_values(array_unique($refs));
    }

    private function tag(string $name, array $tag = []): array
    {
        $slug = Str::slug($name) ?: substr(md5($name), 0, 8);

        return [
            'name' => $name,
            'title' => (string) ($tag['x-displayName'] ?? $name),
            'id' => 'tag/'.$slug,
            'description' => $this->markdown($tag['description'] ?? ''),
            'operations' => [],
        ];
    }

    /** Operaciones sin etiqueta: se agrupan por el primer segmento de la ruta (/cards/{serial} → cards). */
    private function fallbackTag(string $path): string
    {
        foreach (explode('/', $path) as $segment) {
            if ($segment !== '' && ! str_starts_with($segment, '{')) {
                return $segment;
            }
        }

        return 'general';
    }

    private function operation(string $method, string $path, array $op, array $pathItem, string $baseUrl): array
    {
        // Parámetros del path item + de la operación (la operación manda si repiten nombre y ubicación).
        $params = [];
        foreach (array_merge((array) ($pathItem['parameters'] ?? []), (array) ($op['parameters'] ?? [])) as $param) {
            $param = $this->deref($param);
            if (is_array($param) && isset($param['name'], $param['in'])) {
                $params[$param['in'].':'.$param['name']] = $param;
            }
        }

        $groups = [];
        $headers = $this->authHeaders($op);
        $query = [];
        foreach ($params as $param) {
            $schema = $param['schema'] ?? ($this->media((array) ($param['content'] ?? []))[1]['schema'] ?? []);
            $required = (bool) ($param['required'] ?? $param['in'] === 'path');
            $node = $this->node((string) $param['name'], $schema, $required, [], 0);
            $node['description'] = $this->inline($param['description'] ?? '') ?: $node['description'];
            if (array_key_exists('example', $param)) {
                $node['example'] = $this->scalar($param['example']);
            }
            $groups[$param['in']][] = $node;

            $idempotency = strcasecmp($param['name'], 'Idempotency-Key') === 0;
            $value = $param['example'] ?? ($idempotency ? '3f6c1b7e-9a2d-4c58-8e41-0b7d2f9a6c15' : $this->sample($schema));
            $value = is_string($value) ? $value : (string) json_encode($value);
            if ($param['in'] === 'header' && ($required || $idempotency)) {
                $headers[] = $param['name'].': '.$value;
            }
            if ($param['in'] === 'query' && $required) {
                $query[$param['name']] = $value;
            }
        }

        $body = null;
        $payload = null;
        $requestBody = $this->deref($op['requestBody'] ?? null);
        if (is_array($requestBody)) {
            [$type, $media] = $this->media((array) ($requestBody['content'] ?? []));
            $schema = $this->schema($media['schema'] ?? []);
            $body = [
                'mediaType' => $type,
                'required' => (bool) ($requestBody['required'] ?? false),
                'description' => $this->markdown($requestBody['description'] ?? ''),
                'type' => $schema ? $this->typeLabel($schema) : null,
                'ref' => $this->refOf($schema),
                'nodes' => $this->children($schema, [], 0, 'request'),
            ];
            if ($this->hasSample($media)) {
                $payload = $this->shared($this->code($this->mediaSample($media, 'request')), (string) ($type ?? 'application/json'));
                $headers[] = 'Content-Type: '.($type ?? 'application/json');
            }
        }

        $responses = [];
        $responseSamples = [];
        $expanded = [];
        $accept = null;
        $codes = array_keys((array) ($op['responses'] ?? []));
        usort($codes, fn ($a, $b) => ($a === 'default') <=> ($b === 'default') ?: strnatcmp((string) $a, (string) $b));
        foreach ($codes as $code) {
            $response = $this->deref($op['responses'][$code]);
            if (! is_array($response)) {
                continue;
            }
            [$type, $media] = $this->media((array) ($response['content'] ?? []));
            if ($type !== null && str_contains($type, 'json')) {
                $accept ??= $type;
            }
            $schema = $this->schema($media['schema'] ?? []);
            // Un esquema idéntico a otro de esta operación (200/201, errores comunes) se expande solo una vez.
            $signature = $schema ? md5(serialize($schema)) : null;
            $same = $signature ? ($expanded[$signature] ?? null) : null;
            $tone = match (substr((string) $code, 0, 1)) {
                '2' => 'success',
                '4', '5', 'd' => 'error',
                default => 'info',
            };
            $refs = $this->refsOf($schema);
            // Un error de components/responses se repite en casi todas las operaciones: fila compacta con enlace a «Esquemas»
            // (solo si hay esquema al que enlazar; uno en línea se dibuja aquí).
            $common = $tone === 'error' && is_string($op['responses'][$code]['$ref'] ?? null) && $refs !== [];
            $nodes = $same || $common ? [] : $this->children($schema, [], 0, 'response');
            // «Mismo esquema que…» solo apunta a respuestas que dibujan su propio árbol.
            if ($signature && $nodes) {
                $expanded[$signature] ??= (string) $code;
            }
            $responses[] = [
                'code' => (string) $code,
                'tone' => $tone,
                'description' => $this->inline($response['description'] ?? ''),
                'mediaType' => $type,
                'type' => $schema ? $this->typeLabel($schema) : null,
                'refs' => $refs,
                'same' => $same,
                'nodes' => $nodes,
            ];
            if ($this->hasSample($media)) {
                $responseSamples[] = ['label' => (string) $code, 'tone' => $tone, 'meta' => $type] + $this->shared($this->code($this->mediaSample($media, 'response')), (string) $type);
            }
        }

        $url = $baseUrl.$path.($query ? '?'.http_build_query($query) : '');
        $operationId = preg_replace('/[^A-Za-z0-9_.-]+/', '-', (string) ($op['operationId'] ?? ''));

        return [
            'key' => $operationId !== '' ? $operationId : Str::slug($method.' '.strtr($path, ['/' => ' ', '{' => '', '}' => ''])),
            'method' => $method,
            'path' => $path,
            'url' => $baseUrl.$path,
            'summary' => (string) ($op['summary'] ?? $op['operationId'] ?? strtoupper($method).' '.$path),
            'description' => $this->markdown($op['description'] ?? ''),
            'deprecated' => (bool) ($op['deprecated'] ?? false),
            'security' => $this->security($op),
            'parameters' => $groups,
            'body' => $body,
            'responses' => $responses,
            'payload' => $payload,
            // Sin Accept JSON, Laravel (y muchos frameworks) responde los errores con redirección o HTML.
            'curl' => $this->curl($method, $url, $accept ? [...$headers, 'Accept: '.$accept] : $headers, $payload['raw'] ?? null),
            'responseSamples' => $responseSamples,
        ];
    }

    /** Requisitos de seguridad efectivos (los de la operación o los globales). */
    private function security(array $op): array
    {
        $out = [];
        foreach ((array) ($op['security'] ?? $this->spec['security'] ?? []) as $requirement) {
            foreach ((array) $requirement as $name => $scopes) {
                $scheme = $this->deref($this->spec['components']['securitySchemes'][$name] ?? []);
                $label = match ($scheme['type'] ?? null) {
                    'http' => 'HTTP '.ucfirst((string) ($scheme['scheme'] ?? '')),
                    'apiKey' => __('API key in :in ":name"', ['in' => $scheme['in'] ?? 'header', 'name' => $scheme['name'] ?? $name]),
                    'oauth2' => 'OAuth 2.0',
                    'openIdConnect' => 'OpenID Connect',
                    default => (string) $name,
                };
                $out[] = ['name' => (string) $name, 'label' => $label, 'scopes' => array_values(array_filter((array) $scopes, 'is_string'))];
            }
        }

        return $out;
    }

    private function authHeaders(array $op): array
    {
        $requirement = (array) (((array) ($op['security'] ?? $this->spec['security'] ?? []))[0] ?? []);
        $headers = [];
        foreach (array_keys($requirement) as $name) {
            $scheme = $this->deref($this->spec['components']['securitySchemes'][$name] ?? []);
            $headers[] = match (true) {
                ($scheme['type'] ?? null) === 'http' && strtolower($scheme['scheme'] ?? '') === 'basic' => 'Authorization: Basic '.__('BASE64_USER_PASSWORD'),
                ($scheme['type'] ?? null) === 'apiKey' && ($scheme['in'] ?? null) === 'header' => ($scheme['name'] ?? 'X-API-Key').': '.__('YOUR_API_KEY'),
                in_array($scheme['type'] ?? null, ['http', 'oauth2', 'openIdConnect'], true) => 'Authorization: Bearer '.__('YOUR_API_KEY'),
                default => null,
            };
        }

        return array_values(array_filter($headers));
    }

    private function curl(string $method, string $url, array $headers, ?string $payload): string
    {
        $quote = fn (string $s) => "'".str_replace("'", "'\\''", $s)."'";
        $lines = ['curl -X '.strtoupper($method).' '.$quote($url)];
        foreach ($headers as $header) {
            $lines[] = '  -H '.$quote($header);
        }
        if ($payload !== null) {
            $lines[] = '  -d '.$quote($payload);
        }

        return implode(" \\\n", $lines);
    }

    /** Elige el contenido JSON (o el primero disponible) de un mapa "content". */
    private function media(array $content): array
    {
        foreach ($content as $type => $media) {
            if (str_contains((string) $type, 'json')) {
                return [(string) $type, (array) $this->deref($media)];
            }
        }
        $type = array_key_first($content);

        return $type === null ? [null, []] : [(string) $type, (array) $this->deref($content[$type])];
    }

    private function hasSample(array $media): bool
    {
        return isset($media['schema']) || array_key_exists('example', $media) || ! empty($media['examples']);
    }

    private function mediaSample(array $media, string $mode): mixed
    {
        if (array_key_exists('example', $media)) {
            return $media['example'];
        }
        foreach ((array) ($media['examples'] ?? []) as $example) {
            $example = $this->deref($example);
            if (is_array($example) && array_key_exists('value', $example)) {
                return $example['value'];
            }
        }

        return $this->sample($media['schema'] ?? [], $mode);
    }

    /** Resuelve $ref locales (#/components/...) conservando el nombre del esquema en "x-ref". */
    private function deref(mixed $node): mixed
    {
        for ($guard = 0; is_array($node) && is_string($node['$ref'] ?? null) && $guard < 20; $guard++) {
            $ref = $node['$ref'];
            $siblings = Arr::except($node, '$ref');
            if (! str_starts_with($ref, '#/')) {
                return $siblings + ['description' => __('External reference: :ref', ['ref' => $ref])];
            }
            $target = $this->spec;
            foreach (explode('/', substr($ref, 2)) as $part) {
                $part = str_replace(['~1', '~0'], ['/', '~'], rawurldecode($part));
                $target = is_array($target) && array_key_exists($part, $target) ? $target[$part] : null;
            }
            if (! is_array($target)) {
                return $siblings;
            }
            $node = $siblings + $target;
            if (str_starts_with($ref, '#/components/schemas/')) {
                $node['x-ref'] ??= substr($ref, 21);
            }
        }

        return $node;
    }

    /** Esquema normalizado: $ref resuelto y allOf fusionado. $seen guarda los $ref en fusión (corta allOf cíclicos). */
    private function schema(mixed $schema, array $seen = []): array
    {
        $ref = is_array($schema) && is_string($schema['$ref'] ?? null) ? $schema['$ref'] : null;
        $schema = $this->deref($schema);
        if (! is_array($schema)) {
            return [];
        }
        if (is_array($schema['allOf'] ?? null)) {
            if ($ref !== null) {
                if (in_array($ref, $seen, true)) {
                    return Arr::except($schema, 'allOf');
                }
                $seen[] = $ref;
            }
            $merged = Arr::except($schema, 'allOf');
            foreach ($schema['allOf'] as $part) {
                $part = $this->schema($part, $seen);
                $merged['properties'] = array_merge($merged['properties'] ?? [], (array) ($part['properties'] ?? []));
                $merged['required'] = array_merge($merged['required'] ?? [], (array) ($part['required'] ?? []));
                $merged += Arr::except($part, ['properties', 'required', 'x-ref']);
            }
            // allOf de un solo $ref (forma de OpenAPI 3.0 para un $ref con nullable o descripción): conserva su nombre,
            // salvo que el envoltorio agregue estructura propia (campos, items, variantes): entonces ya no es ese esquema.
            $own = array_intersect_key($schema, array_flip(['properties', 'additionalProperties', 'items', 'oneOf', 'anyOf']));
            if (count($schema['allOf']) === 1 && isset($part['x-ref']) && ! $own) {
                $merged['x-ref'] ??= $part['x-ref'];
            }
            $schema = array_filter($merged, fn ($v, $k) => ! in_array($k, ['properties', 'required'], true) || $v !== [], ARRAY_FILTER_USE_BOTH);
        }

        return $schema;
    }

    private function type(array $schema): ?string
    {
        $type = $schema['type'] ?? null;
        if (is_array($type)) {
            $type = Arr::first($type, fn ($t) => $t !== 'null');
        }

        return $type ?? match (true) {
            isset($schema['properties']) || isset($schema['additionalProperties']) => 'object',
            isset($schema['items']) => 'array',
            default => null,
        };
    }

    private function isNullable(array $schema): bool
    {
        return ($schema['nullable'] ?? false) === true || (is_array($schema['type'] ?? null) && in_array('null', $schema['type'], true));
    }

    private function typeLabel(array $schema, int $depth = 0): string
    {
        $schema = $this->schema($schema);
        $type = $this->type($schema);
        $label = match (true) {
            isset($schema['oneOf']) => __('one of'),
            isset($schema['anyOf']) => __('any of'),
            $type === 'array' => __('array of :type', ['type' => $depth < 3 ? $this->typeLabel((array) ($schema['items'] ?? []), $depth + 1) : '…']),
            $type === null => __('any type'),
            default => $type,
        };
        if (isset($schema['format']) && is_string($schema['format'])) {
            $label .= ' <'.$schema['format'].'>';
        }
        if (isset($schema['x-ref']) && $type === 'object') {
            $label .= ' ('.$schema['x-ref'].')';
        }

        return $this->isNullable($schema) ? __(':type or null', ['type' => $label]) : $label;
    }

    private function constraints(array $s): array
    {
        $n = fn ($v) => json_encode($v);
        $range = function (?string $min, ?string $max, string $unit = '') {
            $text = match (true) {
                $min !== null && $max !== null => '[ '.$min.' .. '.$max.' ]',
                $min !== null => '>= '.$min,
                $max !== null => '<= '.$max,
                default => null,
            };

            return $text === null ? null : trim($text.' '.$unit);
        };

        $min = isset($s['minimum']) ? $n($s['minimum']) : null;
        $max = isset($s['maximum']) ? $n($s['maximum']) : null;
        $out = [];
        if (($s['exclusiveMinimum'] ?? false) === true || ($s['exclusiveMaximum'] ?? false) === true) {
            $out[] = trim(($min !== null ? '> '.$min : '').($min !== null && $max !== null ? ' '.__('and').' ' : '').($max !== null ? '< '.$max : ''));
        } else {
            $out[] = $range($min, $max);
        }
        $out[] = $range(isset($s['minLength']) ? $n($s['minLength']) : null, isset($s['maxLength']) ? $n($s['maxLength']) : null, __('characters'));
        $out[] = $range(isset($s['minItems']) ? $n($s['minItems']) : null, isset($s['maxItems']) ? $n($s['maxItems']) : null, __('items'));
        if (isset($s['multipleOf'])) {
            $out[] = __('multiple of :n', ['n' => $n($s['multipleOf'])]);
        }
        if (isset($s['pattern']) && is_string($s['pattern'])) {
            $out[] = __('pattern: :pattern', ['pattern' => $s['pattern']]);
        }
        if (! empty($s['uniqueItems'])) {
            $out[] = __('unique items');
        }
        if (! empty($s['readOnly'])) {
            $out[] = __('read-only');
        }
        if (! empty($s['writeOnly'])) {
            $out[] = __('write-only');
        }

        return array_values(array_filter($out));
    }

    /** Nodo del árbol de esquema (propiedad o parámetro). $refs evita expandir esquemas recursivos. */
    private function node(string $name, mixed $schema, bool $required, array $refs, int $depth, string $mode = 'request'): array
    {
        $schema = $this->schema($schema);

        return [
            'name' => $name,
            'required' => $required,
            'type' => $this->typeLabel($schema),
            'constraints' => $this->constraints($schema),
            'enum' => array_map(fn ($v) => $this->scalar($v), array_values((array) ($schema['enum'] ?? []))),
            'default' => array_key_exists('default', $schema) ? $this->scalar($schema['default']) : null,
            'example' => array_key_exists('example', $schema) ? $this->scalar($schema['example']) : null,
            'description' => $this->inline($schema['description'] ?? ''),
            'deprecated' => (bool) ($schema['deprecated'] ?? false),
            'ref' => $this->refOf($schema),
            'children' => $this->children($schema, $refs, $depth + 1, $mode),
        ];
    }

    private function children(array $schema, array $refs, int $depth, string $mode): array
    {
        $schema = $this->schema($schema);
        $ref = $schema['x-ref'] ?? null;
        $linked = $depth >= self::LINK_DEPTH && $this->refOf($schema) !== null;
        if (! $schema || $depth > self::MAX_DEPTH || ($ref && in_array($ref, $refs, true)) || $linked) {
            return [];
        }
        if ($ref) {
            $refs[] = $ref;
        }
        if ($this->type($schema) === 'array') {
            return $this->children((array) ($schema['items'] ?? []), $refs, $depth, $mode);
        }

        $nodes = [];
        $required = (array) ($schema['required'] ?? []);
        // En la sección «Esquemas» (modo schema) se listan todos los campos; readOnly/writeOnly quedan como etiqueta.
        $hidden = ['request' => 'readOnly', 'response' => 'writeOnly'][$mode] ?? null;
        foreach ((array) ($schema['properties'] ?? []) as $name => $prop) {
            $prop = $this->schema($prop);
            if ($hidden && ! empty($prop[$hidden])) {
                continue;
            }
            $nodes[] = $this->node((string) $name, $prop, in_array($name, $required, true), $refs, $depth, $mode);
        }
        if (is_array($schema['additionalProperties'] ?? null) && empty($schema['properties'])) {
            $nodes[] = $this->node('{'.__('key').'}',$schema['additionalProperties'], false, $refs, $depth, $mode);
        }
        foreach (['oneOf', 'anyOf'] as $keyword) {
            foreach ((array) ($schema[$keyword] ?? []) as $i => $variant) {
                $variant = $this->schema($variant);
                $nodes[] = $this->node($variant['title'] ?? $variant['x-ref'] ?? __('option :n', ['n' => $i + 1]), $variant, false, $refs, $depth, $mode);
            }
        }

        return $nodes;
    }

    /** Ejemplo determinista a partir del esquema (example > default > enum > tipo). */
    private function sample(mixed $schema, string $mode = 'response', array $refs = [], int $depth = 0): mixed
    {
        $schema = $this->schema($schema);
        foreach (['example', 'default'] as $key) {
            if (array_key_exists($key, $schema)) {
                return $schema[$key];
            }
        }
        if (! empty($schema['enum']) && is_array($schema['enum'])) {
            return reset($schema['enum']);
        }
        $ref = $schema['x-ref'] ?? null;
        if ($depth > self::MAX_DEPTH || ($ref && in_array($ref, $refs, true))) {
            return null;
        }
        if ($ref) {
            $refs[] = $ref;
        }
        foreach (['oneOf', 'anyOf'] as $keyword) {
            if (! empty($schema[$keyword]) && is_array($schema[$keyword])) {
                return $this->sample(reset($schema[$keyword]), $mode, $refs, $depth + 1);
            }
        }

        return match ($this->type($schema)) {
            'object' => $this->sampleObject($schema, $mode, $refs, $depth),
            'array' => isset($schema['items']) ? [$this->sample($schema['items'], $mode, $refs, $depth + 1)] : [],
            'string' => $this->sampleString($schema),
            'integer' => (int) ($schema['minimum'] ?? 0) + (($schema['exclusiveMinimum'] ?? false) === true ? 1 : 0),
            'number' => $schema['minimum'] ?? 0,
            'boolean' => true,
            default => null,
        };
    }

    private function sampleObject(array $schema, string $mode, array $refs, int $depth): object
    {
        $out = [];
        foreach ((array) ($schema['properties'] ?? []) as $name => $prop) {
            $prop = $this->schema($prop);
            if (empty($prop[$mode === 'request' ? 'readOnly' : 'writeOnly'])) {
                $out[$name] = $this->sample($prop, $mode, $refs, $depth + 1);
            }
        }
        if (! $out && is_array($schema['additionalProperties'] ?? null)) {
            $out[__('key')] =$this->sample($schema['additionalProperties'], $mode, $refs, $depth + 1);
        }

        return (object) $out;
    }

    private function sampleString(array $schema): string
    {
        return match ($schema['format'] ?? null) {
            'date' => '2026-01-31',
            'date-time' => '2026-01-31T15:04:05-06:00',
            'time' => '15:04:05',
            'email' => 'customer@example.com',
            'uri', 'url' => 'https://example.com',
            'uuid' => '3fa85f64-5717-4562-b3fc-2c963f66afa6',
            'byte' => 'ZWplbXBsbw==',
            'password' => '********',
            'ipv4' => '192.0.2.10',
            default => 'string',
        };
    }

    private function scalar(mixed $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function markdown(mixed $text): string
    {
        return is_string($text) && trim($text) !== '' ? Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]) : '';
    }

    private function inline(mixed $text): string
    {
        return is_string($text) && trim($text) !== '' ? Str::inlineMarkdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]) : '';
    }

    /** JSON con formato + HTML resaltado (cada token escapado; clases tk-*). */
    private function code(mixed $value): array
    {
        $raw = (string) json_encode($value, self::JSON);

        return ['raw' => $raw, 'html' => self::highlight($raw)];
    }

    /**
     * Un ejemplo de operación idéntico a otro ya dibujado (los errores comunes se repiten en casi todas) no se repite en
     * el HTML: su panel llega vacío con "from" = id del panel original (data-sample) y api-docs.js lo copia al mostrarlo.
     */
    private function shared(array $code, string $meta): array
    {
        $id = 's'.substr(md5($meta.'|'.$code['raw']), 0, 10);
        if (isset($this->drawn[$id])) {
            return ['html' => '', 'from' => $id] + $code;
        }
        $this->drawn[$id] = true;

        return ['id' => $id] + $code;
    }

    /**
     * La puntuación queda sin etiqueta dentro de un único tk-punc que envuelve todo (era la mitad de los <span>), y el
     * texto se escapa sin comillas (va siempre como contenido de elemento, nunca en un atributo).
     */
    public static function highlight(string $json): string
    {
        $parts = preg_split('/("(?:[^"\\\\]|\\\\.)*"(?:\s*:)?|\btrue\b|\bfalse\b|\bnull\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/', $json, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $e = fn (string $s) => htmlspecialchars($s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<span class="tk-punc">'.implode('', array_map(function (string $part) use ($e) {
            if (str_starts_with($part, '"')) {
                return str_ends_with($part, ':')
                    ? '<span class="tk-key">'.$e(rtrim(substr($part, 0, -1))).'</span>'.$e(substr($part, strlen(rtrim(substr($part, 0, -1)))))
                    : '<span class="tk-str">'.$e($part).'</span>';
            }

            return match (true) {
                $part === 'true' || $part === 'false' => '<span class="tk-bool">'.$part.'</span>',
                $part === 'null' => '<span class="tk-null">null</span>',
                is_numeric($part) => '<span class="tk-num">'.$e($part).'</span>',
                default => $e($part),
            };
        }, $parts ?: [])).'</span>';
    }

    /** Ejemplos de la introducción (formato real de errores y webhooks de la plataforma). */
    private function introSamples(?array $docs): array
    {
        $first = null;
        foreach ($docs['tags'] ?? [] as $tag) {
            foreach ($tag['operations'] as $op) {
                if ($op['method'] === 'get' && ! str_contains($op['path'], '{')) {
                    $first ??= $op['curl'];
                }
            }
        }

        return [
            'first' => $first,
            'error' => $this->code(['error' => ['code' => 'forbidden', 'message' => __('The key does not have the cards:write scope.')]]),
            'validation' => $this->code(['message' => __('The amount field is required.'), 'errors' => ['amount' => [__('The amount field is required.')]]]),
            'webhook' => $this->code([
                'id' => '0b8e6f3a-5c2d-4b71-9f0e-7a1d2c3b4e5f',
                'type' => 'transaction.created',
                'created_at' => '2026-01-31T15:04:05-06:00',
                'data' => [
                    'transaction' => ['id' => 981, 'type' => 'earn', 'amount' => 1, 'balance_after' => 7, 'reference' => 'FAC-000123'],
                    'card' => ['serial' => '32852595C80B7B165F61', 'program_type' => 'stamps', 'status' => 'active', 'balance' => 7],
                ],
            ]),
        ];
    }
}
