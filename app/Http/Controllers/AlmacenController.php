<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class AlmacenController extends Controller
{
    private function traerDelAlmacen(): array
    {
        $url = config('services.almacen_api.url');
        if (blank($url)) {
            return ['ok' => false, 'error' => 'Falta configurar ALMACEN_API_URL.'];
        }

        try {
            $items = Cache::remember('almacen_medicamentos', 60, function () use ($url) {
                $token = config('services.almacen_api.token');
                $headers = ['Accept' => 'application/json'];
                if (!blank($token)) {
                    $headers['Authorization'] = 'Bearer ' . $token;
                }

                $items = [];
                $nextUrl = $url;
                $pageCount = 0;

                while ($nextUrl && $pageCount < 20) {
                    if (!$this->sameOrigin($url, $nextUrl)) {
                        throw new RuntimeException('La paginación del almacén apuntó a un origen no permitido.');
                    }

                    $response = Http::withHeaders($headers)
                        ->connectTimeout(8)
                        ->timeout(20)
                        ->get($nextUrl);

                    if (!$response->successful()) {
                        throw new RuntimeException('La API del almacén respondió con HTTP ' . $response->status() . '.');
                    }

                    $body = $response->json();
                    if (!is_array($body)) {
                        throw new RuntimeException('La API del almacén devolvió una respuesta JSON inválida.');
                    }

                    $pageItems = isset($body['data']) && is_array($body['data'])
                        ? $body['data']
                        : (array_is_list($body) ? $body : null);

                    if ($pageItems === null) {
                        throw new RuntimeException('La respuesta del almacén no contiene una lista de medicamentos.');
                    }

                    foreach ($pageItems as $item) {
                        if (is_array($item)) {
                            $items[] = $item;
                        }
                    }

                    $nextUrl = $this->nextPageUrl($url, $body);
                    $pageCount++;
                }

                return $items;
            });

            return ['ok' => true, 'items' => $items];
        } catch (Throwable $exception) {
            Log::warning('No se pudo consultar el catálogo del almacén.', [
                'exception' => $exception::class,
            ]);

            return ['ok' => false, 'error' => $exception->getMessage()];
        }
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'buscar' => 'nullable|string|max:255',
            'refrescar' => 'sometimes|boolean',
        ]);

        if ($request->boolean('refrescar')) {
            Cache::forget('almacen_medicamentos');
        }

        $result = $this->traerDelAlmacen();
        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'error' => $result['error'],
                'data' => [],
            ], 502);
        }

        $items = $result['items'];
        if (!empty($validated['buscar'])) {
            $needle = $this->normalizeForSearch($validated['buscar']);
            $items = array_values(array_filter($items, function (array $item) use ($needle) {
                return str_contains($this->normalizeForSearch($item['nombre'] ?? ''), $needle)
                    || str_contains($this->normalizeForSearch($item['codigo_interno'] ?? ''), $needle);
            }));
        }

        $codes = array_values(array_unique(array_filter(array_map(
            static fn (array $item) => isset($item['codigo_interno']) ? (string) $item['codigo_interno'] : null,
            $items
        ))));

        $localIds = $codes
            ? Medicamento::whereIn('codigo_interno', $codes)->pluck('id', 'codigo_interno')
            : collect();

        $items = array_map(function (array $item) use ($localIds) {
            $item['medicamento_local_id'] = isset($item['codigo_interno'])
                ? ($localIds[$item['codigo_interno']] ?? null)
                : null;

            return $item;
        }, $items);

        return response()->json([
            'ok' => true,
            'total' => count($items),
            'data' => $items,
        ]);
    }

    public function importar(Request $request)
    {
        $validated = $request->validate([
            'codigo_interno' => 'required|string|max:50',
        ]);

        $result = $this->traerDelAlmacen();
        if (!$result['ok']) {
            return response()->json([
                'ok' => false,
                'error' => $result['error'],
            ], 502);
        }

        $item = collect($result['items'])->first(
            fn (array $item) => (string) ($item['codigo_interno'] ?? '') === $validated['codigo_interno']
        );

        if (!$item) {
            return response()->json([
                'ok' => false,
                'error' => 'No se encontró el medicamento en el almacén.',
            ], 404);
        }

        $presentacion = $item['presentacion'] ?? null;
        $nombre = trim((string) ($item['nombre'] ?? ''));
        $defaults = [
            'nombre' => Str::limit($nombre !== '' ? $nombre : 'Medicamento ' . $validated['codigo_interno'], 150, ''),
        ];

        $this->mapOptionalValue($defaults, $item, 'sustancia_activa', ['sustancia_activa']);
        $this->mapOptionalValue($defaults, $item, 'concentracion', ['cantidad_concentracion', 'concentracion']);
        $this->mapOptionalValue($defaults, $item, 'unidad', ['unidad_concentracion', 'unidad']);
        $this->mapOptionalValue($defaults, $item, 'presentacion', ['presentacion']);
        $this->mapOptionalValue($defaults, $item, 'cantidad_presentacion', ['cantidad_presentacion']);
        $this->mapOptionalValue($defaults, $item, 'descripcion_general', ['descripcion_general', 'descripcion']);

        if (Schema::hasColumn('medicamentos', 'se_vende_por')) {
            $presentationText = $this->normalizeForSearch((string) ($presentacion ?? ''));
            $defaults['se_vende_por'] = preg_match(
                '/tablet|psula|capsul|gragea|comprimid|pastilla|perla|capleta|supositorio|vulo/',
                $presentationText
            ) === 1 ? 'pieza' : 'envase';
        }

        try {
            $medicamento = Medicamento::firstOrCreate(
                ['codigo_interno' => $validated['codigo_interno']],
                $defaults
            );
        } catch (QueryException $exception) {
            $medicamento = Medicamento::where('codigo_interno', $validated['codigo_interno'])->first();
            if (!$medicamento) {
                throw $exception;
            }
        }

        return response()->json([
            'ok' => true,
            'creado' => $medicamento->wasRecentlyCreated,
            'medicamento' => [
                'id' => $medicamento->id,
                'nombre' => $medicamento->nombre,
                'codigo_interno' => $medicamento->codigo_interno,
                'concentracion' => $medicamento->concentracion,
                'unidad' => $medicamento->unidad,
                'presentacion' => $medicamento->presentacion,
                'cantidad_presentacion' => $medicamento->cantidad_presentacion,
                'se_vende_por' => $medicamento->se_vende_por,
            ],
        ]);
    }

    private function mapOptionalValue(array &$defaults, array $item, string $target, array $sources): void
    {
        foreach ($sources as $source) {
            if (isset($item[$source]) && $item[$source] !== '') {
                $defaults[$target] = $item[$source];
                return;
            }
        }
    }

    private function normalizeForSearch(string $value): string
    {
        return Str::lower(Str::ascii($value));
    }

    private function nextPageUrl(string $baseUrl, array $body): ?string
    {
        $next = $body['next_page_url'] ?? $body['meta']['next_page_url'] ?? $body['links']['next'] ?? null;

        if (is_array($next)) {
            $next = $next['url'] ?? null;
        }

        if (is_string($next) && $next !== '') {
            return $this->resolveUrl($baseUrl, $next);
        }

        $nextPage = $body['meta']['next_page'] ?? null;
        if (is_numeric($nextPage) && (int) $nextPage > 0) {
            return $this->withPageQuery($baseUrl, (int) $nextPage);
        }

        $currentPage = $body['current_page'] ?? null;
        $lastPage = $body['last_page'] ?? null;
        if (is_numeric($currentPage) && is_numeric($lastPage) && (int) $currentPage < (int) $lastPage) {
            return $this->withPageQuery($baseUrl, (int) $currentPage + 1);
        }

        return null;
    }

    private function resolveUrl(string $baseUrl, string $nextUrl): string
    {
        if (parse_url($nextUrl, PHP_URL_SCHEME)) {
            return $nextUrl;
        }

        $base = parse_url($baseUrl);
        $origin = ($base['scheme'] ?? 'http') . '://' . ($base['host'] ?? '');
        if (isset($base['port'])) {
            $origin .= ':' . $base['port'];
        }

        if (str_starts_with($nextUrl, '?')) {
            return $origin . ($base['path'] ?? '') . $nextUrl;
        }

        if (str_starts_with($nextUrl, '/')) {
            return $origin . $nextUrl;
        }

        $basePath = $base['path'] ?? '/';
        $directory = str_ends_with($basePath, '/') ? $basePath : dirname($basePath) . '/';

        return $origin . $directory . $nextUrl;
    }

    private function withPageQuery(string $url, int $page): string
    {
        $parts = parse_url($url);
        parse_str($parts['query'] ?? '', $query);
        $query['page'] = $page;

        $resolved = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $resolved .= ':' . $parts['port'];
        }

        return $resolved . ($parts['path'] ?? '') . '?' . http_build_query($query);
    }

    private function sameOrigin(string $baseUrl, string $targetUrl): bool
    {
        $base = parse_url($baseUrl);
        $target = parse_url($targetUrl);

        return strtolower($base['scheme'] ?? '') === strtolower($target['scheme'] ?? '')
            && strtolower($base['host'] ?? '') === strtolower($target['host'] ?? '')
            && ($base['port'] ?? null) === ($target['port'] ?? null);
    }
}
