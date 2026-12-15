<?php

namespace App\Marketing;

use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyTransaction;
use App\Models\PrizeGame;
use App\Models\PrizeGamePrize;
use App\Models\PrizePlay;
use App\Models\Tenant;
use App\Wallet\WalletSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Juegos de premios (Marketing › Juegos de premios): ruleta o rasca y gana, varios por negocio y con fechas (temporadas).
 * Cada N visitas en las que el cliente acumula gana una oportunidad del juego en curso (una pendiente a la vez) y un aviso
 * en su pase de Wallet; juega en la página de su tarjeta mientras el juego siga en curso. El servidor decide el resultado
 * con las probabilidades y existencias; la animación solo lo muestra. Descuentos y productos se vuelven un cupón
 * personal de un uso (código WIN-XXXXXX) que el equipo aplica en caja; los sellos o puntos extra se acreditan al instante.
 * Un juego con jugadas o un premio que alguien ganó no se pueden borrar: se pausa el juego o se pone el premio en 0 %.
 */
class PrizeGames
{
    public const MAX_PRIZES = 20; // premios por juego, incluidos los retirados al 0 %

    public const MAX_ON_WHEEL = 12; // casillas con premio en la ruleta (más «La próxima»): con más, los nombres se enciman

    /** El juego que da oportunidades ahora. Si dos coinciden, el que empezó más tarde (una temporada sobre el de siempre). */
    public static function current(Tenant $tenant): ?PrizeGame
    {
        if (! $tenant->hasFeature('games')) {
            return null;
        }

        return PrizeGame::withoutGlobalScopes()->where('tenant_id', $tenant->id)->running()
            ->whereHas('prizes', fn ($q) => $q->withoutGlobalScopes()->where('chance', '>', 0))
            ->orderByRaw('starts_at IS NULL')->orderByDesc('starts_at')->orderByDesc('id')->first();
    }

    /** Valida y guarda un juego con sus premios (nuevo si $game es null). */
    public static function save(Tenant $tenant, ?PrizeGame $game, array $input): PrizeGame
    {
        $data = validator($input, [
            'name' => ['required', 'string', 'max:80'],
            'style' => ['required', Rule::in(array_keys(PrizeGame::STYLES))],
            'is_active' => ['required', 'boolean'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'every_visits' => ['required', 'integer', 'min:1', 'max:20'],
            'coupon_days' => ['required', 'integer', 'min:1', 'max:365'],
            'message' => ['nullable', 'string', 'max:150'],
            'prizes' => ['nullable', 'array', 'max:'.(self::MAX_PRIZES * 2)], // filas enviadas: incluye las quitadas (nombre vacío)
            'prizes.*.id' => ['nullable', 'integer'],
            'prizes.*.label' => ['nullable', 'string', 'max:40'],
            'prizes.*.type' => ['nullable', Rule::in(array_keys(PrizeGamePrize::TYPES))],
            'prizes.*.value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'prizes.*.chance' => ['nullable', 'required_with:prizes.*.label', 'integer', 'min:0', 'max:100'],
            'prizes.*.stock' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ], [], [
            'name' => __('name'), 'starts_on' => __('start date'), 'ends_on' => __('end date'), 'every_visits' => __('visits'),
            'coupon_days' => __('days'), 'message' => __('message'), 'prizes.*.label' => __('prize'), 'prizes.*.value' => __('value'),
            'prizes.*.chance' => __('chance'), 'prizes.*.stock' => __('quantity'),
        ])->validate();

        $existing = $game ? PrizeGamePrize::withoutGlobalScopes()->where('prize_game_id', $game->id)->withCount('wins')->get()->keyBy('id') : collect();
        $keep = [];
        $remove = [];
        $errors = [];
        foreach ($data['prizes'] ?? [] as $i => $row) {
            $current = isset($row['id']) ? $existing->get((int) $row['id']) : null;
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                if ($current && $current->wins_count > 0) {
                    $errors["prizes.$i.label"] = __('Customers already won “:prize”: it can’t be removed. Set its chance to 0 so it no longer comes out.', ['prize' => $current->label]);
                } elseif ($current) {
                    $remove[] = $current->id;
                }

                continue;
            }
            $type = $row['type'] ?? 'product';
            $value = (float) ($row['value'] ?? 0);
            $error = match (true) {
                $type === 'percent' && ($value <= 0 || $value > 100) => __('Enter a percentage between 1 and 100.'),
                $type === 'fixed' && $value <= 0 => __('Enter the discount amount.'),
                $type === 'bonus' && ($value < 1 || $value > 1000 || floor($value) !== $value) => __('Enter a whole number between 1 and 1,000.'),
                default => null,
            };
            if ($error) {
                $errors["prizes.$i.value"] = $error;
            }
            $keep[] = ['model' => $current, 'label' => $label, 'type' => $type, 'value' => $type === 'product' ? null : $value,
                'chance' => (int) $row['chance'], 'stock' => isset($row['stock']) ? (int) $row['stock'] : null];
        }
        // Premios del juego que no vinieron en el formulario: se conservan (solo se quitan vaciando su nombre).
        $sent = collect($keep)->pluck('model.id')->merge($remove)->filter();
        $untouched = $existing->reject(fn ($p) => $sent->contains($p->id));
        if (count($keep) + $untouched->count() > self::MAX_PRIZES) {
            $errors['prizes'] = __('A game can have up to :max prizes.', ['max' => self::MAX_PRIZES]);
        } elseif ($data['style'] === 'wheel' && collect($keep)->where('chance', '>', 0)->count() + $untouched->where('chance', '>', 0)->count() > self::MAX_ON_WHEEL) {
            $errors['prizes'] = __('The wheel fits up to :max prizes with a chance above 0%. Set the rest to 0 or use the scratch card.', ['max' => self::MAX_ON_WHEEL]);
        } elseif (array_sum(array_column($keep, 'chance')) + $untouched->sum('chance') > 100) {
            $errors['prizes'] = __('The chances add up to more than 100%. The rest is the chance of not winning.');
        } elseif (! collect($keep)->where('chance', '>', 0)->count() && ! $untouched->where('chance', '>', 0)->count()) {
            $errors['prizes'] = __('Add at least one prize with a chance above 0%.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $zone = $tenant->timezone ?: config('app.timezone');
        $fields = [
            'name' => $data['name'], 'style' => $data['style'], 'is_active' => (bool) $data['is_active'],
            'starts_at' => ($data['starts_on'] ?? null) ? CarbonImmutable::parse($data['starts_on'], $zone)->startOfDay()->utc() : null,
            'ends_at' => ($data['ends_on'] ?? null) ? CarbonImmutable::parse($data['ends_on'], $zone)->endOfDay()->utc() : null,
            'every_visits' => (int) $data['every_visits'], 'coupon_days' => (int) $data['coupon_days'],
            'message' => trim((string) ($data['message'] ?? '')) ?: null,
        ];

        return DB::transaction(function () use ($tenant, $game, $fields, $keep, $remove) {
            $isNew = ! $game;
            $game ??= new PrizeGame;
            $game->forceFill(['tenant_id' => $tenant->id] + $fields)->save();
            foreach ($keep as $sort => $row) {
                $prize = $row['model'] ?? new PrizeGamePrize;
                $prize->forceFill(['tenant_id' => $tenant->id, 'prize_game_id' => $game->id, 'sort' => $sort] + array_diff_key($row, ['model' => 1]))->save();
            }
            PrizeGamePrize::withoutGlobalScopes()->whereIn('id', $remove)->whereDoesntHave('wins')->delete();
            audit($isNew ? 'prize_game.created' : 'prize_game.updated', $game, ['name' => $game->name, 'active' => $game->is_active, 'prizes' => count($keep)], $tenant->id);

            return $game->fresh();
        });
    }

    /** Borra un juego sin jugadas. Con jugadas no se puede (su historial y sus premios quedan): se pausa o se le pone fin. */
    public static function delete(PrizeGame $game): void
    {
        if (PrizePlay::withoutGlobalScopes()->where('prize_game_id', $game->id)->exists()) {
            throw ValidationException::withMessages(['game' => __('This game already has plays, so it can’t be deleted. Pause it or give it an end date instead.')]);
        }
        audit('prize_game.deleted', $game, ['name' => $game->name], $game->tenant_id);
        $game->delete();
    }

    public static function defaultMessage(Tenant $tenant): string
    {
        return with_locale($tenant->locale, fn () => __('You have a prize to play! Open your card and try your luck.'));
    }

    /** Tras cada acumulación (DomainEventSubscriber): una oportunidad del juego en curso cada N visitas, si no tiene otra. */
    public function onEarn(LoyaltyTransaction $tx): void
    {
        if ($tx->type !== 'earn' || $tx->amount <= 0) {
            return;
        }
        $card = $tx->card;
        $tenant = $card->program->loadMissing('tenant')->tenant;
        $customer = $card->customer;
        $game = self::current($tenant);
        if (! $game || $customer->anonymized_at || ! $card->isUsable()) {
            return;
        }
        if (ReviewRequests::visits($customer) % max(1, $game->every_visits) !== 0 || self::pending($card)) {
            return; // ponytail: dos visitas simultáneas pueden dar dos oportunidades; no se bloquea por algo tan raro
        }

        PrizePlay::create(['tenant_id' => $tenant->id, 'prize_game_id' => $game->id, 'customer_id' => $customer->id, 'loyalty_card_id' => $card->id, 'loyalty_transaction_id' => $tx->id]);
        app(WalletSyncService::class)->message($card, $game->name, $game->message ?: self::defaultMessage($tenant));
    }

    /** La oportunidad sin jugar de la tarjeta, si su juego sigue en curso (al terminar la temporada, vence). */
    public static function pending(LoyaltyCard $card): ?PrizePlay
    {
        return PrizePlay::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->whereNull('played_at')
            ->whereHas('game', fn ($q) => $q->withoutGlobalScopes()->running())->oldest('id')->first();
    }

    /** Premios que pueden salir (probabilidad > 0), en el orden de la ruleta. */
    public static function prizes(PrizeGame $game): Collection
    {
        return PrizeGamePrize::withoutGlobalScopes()->where('prize_game_id', $game->id)->where('chance', '>', 0)->orderBy('sort')->orderBy('id')->get();
    }

    /** Juega la oportunidad (una sola vez: si ya se jugó, devuelve el mismo resultado). */
    public function play(PrizePlay $play): PrizePlay
    {
        return DB::transaction(function () use ($play) {
            $play = PrizePlay::withoutGlobalScopes()->lockForUpdate()->findOrFail($play->id);
            if ($play->played_at) {
                return $play->load(['coupon' => fn ($q) => $q->withoutGlobalScopes(), 'game' => fn ($q) => $q->withoutGlobalScopes()]);
            }
            $card = LoyaltyCard::withoutGlobalScopes()->with(['program' => fn ($q) => $q->withoutGlobalScopes()->with('tenant')])->findOrFail($play->loyalty_card_id);
            $tenant = $card->program->tenant;
            $game = PrizeGame::withoutGlobalScopes()->findOrFail($play->prize_game_id);
            $prize = $this->draw($card, self::prizes($game));

            $coupon = null;
            if ($prize?->type === 'bonus') {
                app(LoyaltyService::class)->bonus($card, (int) $prize->value, OperationContext::system("prize:{$play->id}"),
                    with_locale($tenant->locale, fn () => __('Prize game: :prize', ['prize' => $prize->label])));
            } elseif ($prize) {
                $coupon = (new Coupon)->forceFill([
                    'tenant_id' => $tenant->id, 'customer_id' => $play->customer_id, 'code' => $this->code($tenant), 'name' => $prize->label,
                    'discount_type' => $prize->type, 'value' => $prize->type === 'product' ? 0 : (int) round($prize->value * 100),
                    'max_uses' => 1, 'max_uses_per_customer' => 1, 'starts_at' => now(), 'ends_at' => now()->addDays($game->coupon_days)->endOfDay(),
                ]);
                $coupon->save();
            }

            $play->update(['played_at' => now(), 'prize_id' => $prize?->id, 'prize_label' => $prize?->label, 'coupon_id' => $coupon?->id]);
            $play->setRelation('coupon', $coupon)->setRelation('game', $game);

            // El aviso del pase («¡Tienes un premio por jugar!») pasa a decir qué ganó, con el código para la caja.
            $result = with_locale($tenant->locale, fn () => self::result($play, $tenant));
            app(WalletSyncService::class)->message($card, $game->name, $result['title'].' '.$result['text']);

            return $play;
        });
    }

    /** Sorteo con las probabilidades; un premio agotado o que la tarjeta no admite cuenta como «sin premio». */
    private function draw(LoyaltyCard $card, Collection $prizes): ?PrizeGamePrize
    {
        $roll = random_int(1, 100);
        $sum = 0;
        foreach ($prizes as $prize) {
            $sum += $prize->chance;
            if ($roll > $sum) {
                continue;
            }
            $soldOut = $prize->stock && PrizePlay::withoutGlobalScopes()->where('prize_id', $prize->id)->count() >= $prize->stock;
            $unsupported = $prize->type === 'bonus' && ! in_array($card->engine()->key(), ['stamps', 'points', 'cashback'], true);

            return $soldOut || $unsupported ? null : $prize;
        }

        return null;
    }

    /** Código fácil de dictar en caja: sin 0/O ni 1/I/L. */
    private function code(Tenant $tenant): string
    {
        do {
            $code = 'WIN-'.implode('', array_map(fn () => 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)], range(1, 6)));
        } while (Coupon::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('code', $code)->exists());

        return $code;
    }

    /** Premios ganados con la tarjeta que todavía se pueden usar en caja (código vigente y sin usar), el más nuevo primero. */
    public static function unused(LoyaltyCard $card): Collection
    {
        return PrizePlay::withoutGlobalScopes()->where('loyalty_card_id', $card->id)->whereNotNull('coupon_id')
            ->whereHas('coupon', fn ($q) => $q->withoutGlobalScopes()->where('is_active', true)->where('ends_at', '>', now())->whereColumn('uses_count', '<', 'max_uses'))
            ->with(['coupon' => fn ($q) => $q->withoutGlobalScopes()])->latest('id')->get();
    }

    /** Lo que ve el cliente en su tarjeta: el juego si tiene una oportunidad, y sus premios sin usar. */
    public static function forCard(LoyaltyCard $card, Tenant $tenant): ?array
    {
        if (! $tenant->hasFeature('games') || ! $card->isUsable()) {
            return null;
        }
        $won = self::unused($card);
        $pending = self::pending($card);
        if (! $pending && $won->isEmpty()) {
            return null;
        }
        $game = $pending ? PrizeGame::withoutGlobalScopes()->find($pending->prize_game_id) : null;

        return [
            'pending' => $pending !== null,
            'name' => $game?->name,
            'style' => $game?->style ?? 'wheel',
            'slices' => $game ? [...self::prizes($game)->pluck('label')->all(), __('Next time')] : [],
            'won' => $won->map(fn (PrizePlay $p) => ['label' => $p->prize_label, 'code' => $p->coupon->code, 'until' => $p->coupon->ends_at])->all(),
        ];
    }

    /** Resultado para el cliente: en qué casilla cae la ruleta y el texto (en el idioma actual). */
    public static function result(PrizePlay $play, Tenant $tenant): array
    {
        $ids = self::prizes($play->game)->pluck('id')->all();
        $index = $play->prize_id !== null ? array_search($play->prize_id, $ids, true) : false;
        $coupon = $play->coupon;

        return [
            'won' => $play->prize_id !== null,
            'slice' => $index === false ? count($ids) : $index,
            'title' => $play->prize_id !== null ? __('You won: :prize', ['prize' => $play->prize_label]) : __('So close!'),
            'text' => match (true) {
                $coupon !== null => __('Show the code :code at checkout before :date.', ['code' => $coupon->code, 'date' => $coupon->ends_at->timezone($tenant->timezone)->format('d/m/Y')]),
                $play->prize_id !== null => __('It is already on your card.'),
                default => __('No prize this time. Keep visiting for another chance.'),
            },
            'code' => $coupon?->code,
        ];
    }

    /** Estado de una oportunidad para el reporte: [etiqueta en inglés, color del badge]. */
    public static function status(PrizePlay $play, bool $used): array
    {
        return match (true) {
            ! $play->played_at => $play->game?->status() === 'running' ? ['Waiting to play', 'blue'] : ['Chance expired', 'slate'],
            ! $play->prize_id => ['No prize', 'slate'],
            ! $play->coupon_id => ['Added to the card', 'green'],
            $used => ['Used at checkout', 'green'],
            $play->coupon?->ends_at?->isPast() ?? false => ['Code expired', 'amber'],
            default => ['Not used yet', 'amber'],
        };
    }

    /** IDs de los cupones de premio ya usados en caja, para el reporte y la exportación. */
    public static function usedCoupons(PrizeGame $game): array
    {
        return CouponRedemption::withoutGlobalScopes()
            ->whereIn('coupon_id', PrizePlay::withoutGlobalScopes()->where('prize_game_id', $game->id)->whereNotNull('coupon_id')->select('coupon_id'))
            ->distinct()->pluck('coupon_id')->all();
    }

    /** Reporte de un juego: oportunidades, jugadas, premios ganados y usados, por premio y por día (últimos 30). */
    public static function report(PrizeGame $game, Tenant $tenant): array
    {
        $plays = PrizePlay::withoutGlobalScopes()->where('prize_game_id', $game->id);
        $used = self::usedCoupons($game);
        // Usado = cupón aplicado en caja, o sellos/puntos (se acreditan al ganarlos).
        $usedByPrize = (clone $plays)->whereNotNull('prize_id')->where(fn ($q) => $q->whereNull('coupon_id')->orWhereIn('coupon_id', $used ?: [0]))
            ->groupBy('prize_id')->selectRaw('prize_id, count(*) as total')->pluck('total', 'prize_id');
        $given = (clone $plays)->count();
        $played = (clone $plays)->whereNotNull('played_at')->count();
        $won = (clone $plays)->whereNotNull('prize_id')->count();

        // ponytail: agrupa por día en PHP (zona del negocio); con cientos de miles de jugadas al mes, agrupar en SQL.
        $zone = $tenant->timezone ?: config('app.timezone');
        $days = collect(range(29, 0))->mapWithKeys(fn ($d) => [now($zone)->subDays($d)->format('d/m') => 0])->all();
        $wins = $days;
        (clone $plays)->whereNotNull('played_at')->where('played_at', '>=', now()->subDays(30))->get(['played_at', 'prize_id'])
            ->each(function (PrizePlay $p) use (&$days, &$wins, $zone) {
                $key = $p->played_at->timezone($zone)->format('d/m');
                if (isset($days[$key])) {
                    $days[$key]++;
                    $wins[$key] += $p->prize_id ? 1 : 0;
                }
            });

        return [
            'given' => $given, 'played' => $played, 'won' => $won, 'used' => (int) $usedByPrize->sum(),
            'play_rate' => $given ? (int) round($played / $given * 100) : 0,
            'win_rate' => $played ? (int) round($won / $played * 100) : 0,
            'use_rate' => $won ? (int) round($usedByPrize->sum() / $won * 100) : 0,
            'prizes' => PrizeGamePrize::withoutGlobalScopes()->where('prize_game_id', $game->id)->withCount('wins')->orderBy('sort')->orderBy('id')->get()
                ->map(fn ($p) => ['prize' => $p, 'won' => $p->wins_count, 'used' => (int) ($usedByPrize[$p->id] ?? 0), 'left' => $p->stock ? max(0, $p->stock - $p->wins_count) : null]),
            'plays_by_day' => $days,
            'wins_by_day' => $wins,
        ];
    }
}
