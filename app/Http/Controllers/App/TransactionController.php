<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Loyalty\LoyaltyService;
use App\Loyalty\OperationContext;
use App\Models\Branch;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgram;
use App\Models\LoyaltyTransaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/** Libro mayor de fidelización: consulta, reversión compensatoria y ajustes auditados. */
class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $scope = $request->user()->reportBranchIds();

        return view('app.transactions.index', [
            'transactions' => $this->filtered($request)->with(['card.program', 'card.customer', 'user:id,name', 'branch:id,name', 'reversal:id,reverses_transaction_id'])
                ->latest('id')->paginate(30)->withQueryString(),
            'branches' => Branch::when($scope !== null, fn ($q) => $q->whereKey($scope))->orderBy('name')->pluck('name', 'id'),
            'programs' => LoyaltyProgram::orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** Descarga los movimientos filtrados (mismos filtros y alcance por sucursal que la pantalla). */
    public function export(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'export');
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';
        $tz = tenant()->timezone;
        $headers = array_map(fn ($h) => __($h), ['ID', 'Date', 'Customer', 'Card', 'Program', 'Type', 'Quantity', 'Balance', 'Detail', 'User', 'Branch', 'Reference', 'Reverses']);
        $row = function (LoyaltyTransaction $tx) use ($tz) {
            $engine = $tx->card->engine();

            return [$tx->id, $tx->created_at->timezone($tz)->toDateTimeString(), $tx->card->customer?->name, $tx->card->serial, $tx->card->program->name,
                $tx->typeLabel(), $engine->formatUnits((int) $tx->amount), $engine->formatUnits((int) $tx->balance_after), $tx->description,
                $tx->user?->name ?? __('System/API'), $tx->branch?->name, $tx->reference, $tx->reverses_transaction_id];
        };
        $query = $this->filtered($request)->with(['card.program', 'card.customer', 'user:id,name', 'branch:id,name'])->orderBy('id');
        audit('transactions.exported', null, ['format' => $format, 'filters' => $request->except('format')]);

        return response()->streamDownload(function () use ($format, $headers, $row, $query) {
            if ($format === 'xlsx') {
                $writer = new XlsxWriter;
                $writer->openToFile('php://output');
                // El texto va siempre como texto: OpenSpout escribiría como fórmula un nombre que empieza con =.
                $cells = fn (array $values) => new Row(array_map(fn ($v) => is_string($v) ? new StringCell($v, null) : Cell::fromValue($v), $values));
                $writer->addRow($cells($headers));
                $query->chunk(500, fn ($chunk) => $chunk->each(fn ($tx) => $writer->addRow($cells($row($tx)))));
                $writer->close();

                return;
            }
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel abra el CSV en UTF-8
            fputcsv($out, $headers);
            // Texto que empieza con = + - @ se antepone con ' para que Excel no lo ejecute como fórmula.
            $query->chunk(500, fn ($chunk) => $chunk->each(fn ($tx) => fputcsv($out, array_map(
                fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row($tx)))));
            fclose($out);
        }, 'movimientos-'.now()->format('Ymd-His').'.'.$format, ['Content-Type' => $format === 'xlsx' ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8']);
    }

    public function reverse(Request $request, LoyaltyTransaction $transaction, LoyaltyService $loyalty)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:200']], [], ['reason' => __('reason')]);
        abort_unless($request->user()->canAccessBranch($transaction->branch_id), 403);
        $result = $loyalty->reverse($transaction, new OperationContext('reversal', 'staff', $transaction->branch_id, $request->user()->id), $data['reason']);

        return back()->with('success', $result->replayed ? __('The transaction was already reversed.') : __('Transaction reversed with an offsetting transaction.'));
    }

    public function adjust(Request $request, LoyaltyCard $card, LoyaltyService $loyalty)
    {
        $data = $request->validate(['units' => ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'], 'reason' => ['required', 'string', 'min:5', 'max:200']]);
        $result = $loyalty->adjust($card->load('program.tenant.subscription', 'customer'), $data['units'],
            new OperationContext('adjust:'.Str::uuid(), 'staff', null, $request->user()->id), $data['reason']);

        return back()->with('success', __('Adjustment recorded. Balance: :balance.', ['balance' => $result->card->engine()->formatUnits((int) $result->card->balance)]));
    }

    /** Filtros de la pantalla; un gerente solo ve sus sucursales. */
    public static function filtered(Request $request): Builder
    {
        $f = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(LoyaltyTransaction::TYPES))], 'branch_id' => ['nullable', 'integer'],
            'program_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'serial' => ['nullable', 'string', 'max:20'],
        ]);
        $tz = tenant()->timezone;
        $scope = $request->user()->reportBranchIds();

        return LoyaltyTransaction::query()
            ->when($scope !== null, fn ($q) => $q->whereIn('branch_id', $scope))
            ->when($f['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->when($f['branch_id'] ?? null, fn ($q, $b) => $q->where('branch_id', $b))
            ->when($f['program_id'] ?? null, fn ($q, $p) => $q->whereHas('card', fn ($c) => $c->where('loyalty_program_id', $p)))
            ->when($f['serial'] ?? null, fn ($q, $s) => $q->whereHas('card', fn ($c) => $c->where('serial', Str::upper($s))))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', Carbon::parse($d, $tz)->startOfDay()->utc()))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', Carbon::parse($d, $tz)->endOfDay()->utc()));
    }
}
