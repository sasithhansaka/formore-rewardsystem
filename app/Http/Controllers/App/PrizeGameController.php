<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Marketing\PrizeGames;
use App\Models\PrizeGame;
use App\Models\PrizePlay;
use Illuminate\Http\Request;

/** Marketing › Juegos de premios: varios por temporada, con su reporte (PrizeGames). */
class PrizeGameController extends Controller
{
    public function index()
    {
        $tenant = tenant();

        return view('app.games.index', [
            'games' => PrizeGame::withCount(['plays', 'plays as played_count' => fn ($q) => $q->whereNotNull('played_at'), 'plays as won_count' => fn ($q) => $q->whereNotNull('prize_id')])
                ->with('prizes')->latest('id')->get(),
            'current' => PrizeGames::current($tenant),
            'included' => $tenant->hasFeature('games'),
        ]);
    }

    public function create(PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'games');

        return view('app.games.form', ['game' => new PrizeGame, 'prizes' => collect()]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'games');
        $game = PrizeGames::save(tenant(), null, $this->input($request));

        return redirect()->route('app.games.show', $game)->with('success', __('Prize game created.'));
    }

    public function show(PrizeGame $game)
    {
        $tenant = tenant();

        return view('app.games.show', [
            'game' => $game,
            'report' => PrizeGames::report($game, $tenant),
            'plays' => $game->plays()->with(['customer:id,name', 'coupon', 'game'])->latest('id')->paginate(25),
            'used' => PrizeGames::usedCoupons($game),
        ]);
    }

    public function edit(PrizeGame $game)
    {
        return view('app.games.form', ['game' => $game, 'prizes' => $game->prizes()->withCount('wins')->get()]);
    }

    public function update(Request $request, PrizeGame $game)
    {
        PrizeGames::save(tenant(), $game, $this->input($request));

        return redirect()->route('app.games.show', $game)->with('success', __('Prize game saved.'));
    }

    public function destroy(PrizeGame $game)
    {
        PrizeGames::delete($game);

        return redirect()->route('app.games.index')->with('success', __('Prize game deleted.'));
    }

    /** Cada oportunidad del juego en CSV (para Excel). */
    public function export(PrizeGame $game, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'export');
        $tz = tenant()->timezone;
        $used = array_flip(PrizeGames::usedCoupons($game));
        $headers = array_map(fn ($h) => __($h), ['Chance given', 'Played', 'Customer', 'Prize', 'Code', 'Valid until', 'Status']);
        $query = $game->plays()->with(['customer:id,name', 'coupon', 'game'])->orderBy('id');
        audit('prize_game.exported', $game, ['name' => $game->name]);

        return response()->streamDownload(function () use ($query, $headers, $tz, $used) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel abra el CSV en UTF-8
            fputcsv($out, $headers);
            $query->chunk(500, fn ($chunk) => $chunk->each(function (PrizePlay $p) use ($out, $tz, $used) {
                $row = [$p->created_at->timezone($tz)->format('Y-m-d H:i'), $p->played_at?->timezone($tz)->format('Y-m-d H:i'), $p->customer?->name,
                    $p->prize_label ?? ($p->played_at ? __('No prize') : ''), $p->coupon?->code, $p->coupon?->ends_at?->timezone($tz)->format('Y-m-d'),
                    __(PrizeGames::status($p, isset($used[$p->coupon_id]))[0])];
                // Texto que empieza con = + - @ se antepone con ' para que Excel no lo ejecute como fórmula.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row));
            }));
            fclose($out);
        }, 'juego-'.$game->id.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function input(Request $request): array
    {
        return ['is_active' => $request->boolean('is_active')] + $request->only('name', 'style', 'starts_on', 'ends_on', 'every_visits', 'coupon_days', 'message', 'prizes');
    }
}
