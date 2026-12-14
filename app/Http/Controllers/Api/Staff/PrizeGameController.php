<?php

namespace App\Http\Controllers\Api\Staff;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Marketing\PrizeGames;
use App\Models\PrizeGame;
use App\Models\PrizeGamePrize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Juegos de premios en la app móvil: la lista, el reporte y el mismo formulario del panel (PrizeGames valida y guarda). */
class PrizeGameController extends Controller
{
    public function index(): JsonResponse
    {
        $tenant = tenant();
        $games = PrizeGame::withCount(['prizes', 'plays', 'plays as played_count' => fn ($q) => $q->whereNotNull('played_at'), 'plays as won_count' => fn ($q) => $q->whereNotNull('prize_id')])
            ->latest('id')->get();

        return $this->ok([
            'items' => $games->map(fn (PrizeGame $g) => $this->summary($g) + ['prizes' => $g->prizes_count, 'given' => $g->plays_count, 'played' => $g->played_count, 'won' => $g->won_count])->values(),
            'current_id' => PrizeGames::current($tenant)?->id,
            'included' => $tenant->hasFeature('games'),
        ] + $this->formOptions());
    }

    public function show(int $id): JsonResponse
    {
        $game = PrizeGame::findOrFail($id);
        $tenant = tenant();
        $tz = $tenant->timezone;
        $report = PrizeGames::report($game, $tenant);

        return $this->ok($this->summary($game) + [
            'is_active' => $game->is_active,
            'starts_on' => $game->starts_at?->timezone($tz)->format('Y-m-d'),
            'ends_on' => $game->ends_at?->timezone($tz)->format('Y-m-d'),
            'every_visits' => $game->every_visits, 'coupon_days' => $game->coupon_days, 'message' => $game->message,
            'report' => collect($report)->only(['given', 'played', 'won', 'used', 'play_rate', 'win_rate', 'use_rate'])->all()
                + ['days' => array_keys($report['plays_by_day']), 'plays_by_day' => array_values($report['plays_by_day']), 'wins_by_day' => array_values($report['wins_by_day'])],
            'prizes' => $report['prizes']->map(fn (array $r) => [
                'id' => $r['prize']->id, 'label' => $r['prize']->label, 'type' => $r['prize']->type, 'type_label' => __(PrizeGamePrize::TYPES[$r['prize']->type] ?? $r['prize']->type),
                'value' => $r['prize']->value === null ? null : (float) $r['prize']->value, 'chance' => $r['prize']->chance, 'stock' => $r['prize']->stock,
                'won' => $r['won'], 'used' => $r['used'], 'left' => $r['left'],
            ])->values(),
            'web_path' => 'app/games/'.$game->id,
        ] + $this->formOptions());
    }

    public function store(Request $request, PlanLimits $limits): JsonResponse
    {
        $limits->assertFeature(tenant(), 'games');
        $game = PrizeGames::save(tenant(), null, $this->input($request));

        return $this->ok(['message' => __('Prize game created.'), 'id' => $game->id], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $game = PrizeGames::save(tenant(), PrizeGame::findOrFail($id), $this->input($request));

        return $this->ok(['message' => __('Prize game saved.'), 'id' => $game->id]);
    }

    public function destroy(int $id): JsonResponse
    {
        PrizeGames::delete(PrizeGame::findOrFail($id));

        return $this->ok(['message' => __('Prize game deleted.')]);
    }

    private function summary(PrizeGame $g): array
    {
        $tz = tenant()->timezone;

        return ['id' => $g->id, 'name' => $g->name, 'style' => $g->style, 'style_label' => __(PrizeGame::STYLES[$g->style] ?? $g->style),
            'status' => $g->status(), 'status_label' => __(PrizeGame::STATUSES[$g->status()]),
            'starts_at' => $g->starts_at?->timezone($tz)->toIso8601String(), 'ends_at' => $g->ends_at?->timezone($tz)->toIso8601String()];
    }

    /** Lo que el formulario necesita: estilos, tipos de premio, topes y el texto sugerido del aviso. */
    private function formOptions(): array
    {
        return [
            'styles' => collect(PrizeGame::STYLES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values(),
            'prize_types' => collect(PrizeGamePrize::TYPES)->map(fn ($label, $key) => ['key' => $key, 'label' => __($label)])->values(),
            'max_prizes' => PrizeGames::MAX_PRIZES, 'max_on_wheel' => PrizeGames::MAX_ON_WHEEL,
            'default_message' => PrizeGames::defaultMessage(tenant()),
        ];
    }

    private function input(Request $request): array
    {
        return ['is_active' => $request->boolean('is_active')] + $request->only('name', 'style', 'starts_on', 'ends_on', 'every_visits', 'coupon_days', 'message', 'prizes');
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }
}
