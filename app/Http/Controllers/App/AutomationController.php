<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Models\AutomationExecution;
use App\Models\AutomationRule;
use App\Models\Campaign;
use App\Models\LoyaltyProgram;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutomationController extends Controller
{
    /** Plantillas de inicio rápido (todas editables antes de guardar). Textos en inglés: se traducen con __() donde se muestran. */
    public const PRESETS = [
        'welcome' => ['name' => 'Welcome message', 'trigger' => 'enrolled', 'action' => 'send_message', 'action_config' => ['channel' => 'wallet', 'subject' => 'Welcome!', 'message' => 'Hi {name}, thanks for joining {program}. Show your card on every visit.']],
        'birthday' => ['name' => 'Happy birthday', 'trigger' => 'birthday', 'action' => 'send_message', 'action_config' => ['channel' => 'wallet', 'subject' => 'Happy birthday!', 'message' => 'Happy birthday, {name}! We look forward to seeing you at {business} with a special treat.']],
        'winback' => ['name' => 'We miss you (30 days)', 'trigger' => 'inactive', 'trigger_config' => ['days' => 30], 'conditions' => ['segments' => ['at_risk', 'lost']], 'action' => 'send_message', 'cooldown_days' => 30,
            'action_config' => ['channel' => 'whatsapp', 'message' => 'Hi {name}, we have not seen you at {business} in a while. This week there is a surprise waiting for you.']],
        'reward' => ['name' => 'Reward available', 'trigger' => 'reward_available', 'action' => 'send_message', 'action_config' => ['channel' => 'wallet', 'subject' => 'You have a reward', 'message' => '{name}, you can now redeem your reward! Balance: {balance}.']],
        'expiring' => ['name' => 'Your points are about to expire', 'trigger' => 'points_expiring', 'trigger_config' => ['days' => 15], 'action' => 'send_message', 'action_config' => ['channel' => 'wallet', 'subject' => 'Your balance expires soon', 'message' => '{name}, your balance of {balance} expires soon. Use it on your next visit!']],
        'vip' => ['name' => 'You moved up a tier', 'trigger' => 'tier_upgraded', 'action' => 'send_message', 'action_config' => ['channel' => 'wallet', 'subject' => 'New tier', 'message' => 'Congratulations {name}! You moved up a tier in {program}.']],
    ];

    public function index()
    {
        return view('app.automations.index', [
            'rules' => AutomationRule::withCount(['executions as done_count' => fn ($q) => $q->where('status', 'done')])->latest()->get(),
            'executions' => AutomationExecution::with(['rule:id,name', 'customer:id,name'])->latest('id')->limit(25)->get(),
        ]);
    }

    public function create(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'automations');
        $preset = self::PRESETS[$request->query('preset')] ?? ['action' => 'send_message', 'trigger' => 'enrolled', 'action_config' => ['channel' => 'wallet']];
        if (isset($preset['name'])) { // la regla se guarda en el idioma de quien la crea
            $preset['name'] = __($preset['name']);
            $preset['action_config'] = collect($preset['action_config'])->map(fn ($v, $k) => in_array($k, ['subject', 'message'], true) ? __($v) : $v)->all();
        }

        return view('app.automations.form', ['rule' => new AutomationRule($preset), 'programs' => LoyaltyProgram::orderBy('name')->pluck('name', 'id')]);
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'automations');
        $rule = AutomationRule::create($this->data($request));
        audit('automation.created', $rule);

        return redirect()->route('app.automations.index')->with('success', __('Automation created.'));
    }

    public function edit(AutomationRule $automation)
    {
        return view('app.automations.form', ['rule' => $automation, 'programs' => LoyaltyProgram::orderBy('name')->pluck('name', 'id')]);
    }

    public function update(Request $request, AutomationRule $automation)
    {
        $automation->update($this->data($request));
        audit('automation.updated', $automation);

        return redirect()->route('app.automations.index')->with('success', __('Automation updated.'));
    }

    public function toggle(AutomationRule $automation)
    {
        $automation->update(['is_active' => ! $automation->is_active]);
        audit('automation.toggled', $automation, ['is_active' => $automation->is_active]);

        return back()->with('success', $automation->is_active ? __('Automation activated.') : __('Automation paused.'));
    }

    public function destroy(AutomationRule $automation)
    {
        audit('automation.deleted', $automation, ['name' => $automation->name]);
        $automation->delete();

        return redirect()->route('app.automations.index')->with('success', __('Automation deleted.'));
    }

    private function data(Request $request): array
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'trigger' => ['required', Rule::in(array_keys(AutomationRule::TRIGGERS))],
            'days' => ['nullable', 'required_if:trigger,inactive,points_expiring', 'integer', 'min:1', 'max:365'],
            'segments' => ['nullable', 'array'], 'segments.*' => [Rule::in(array_keys(config('loyalty.rfm_segments')))],
            'loyalty_program_id' => ['nullable', 'integer'],
            'min_balance' => ['nullable', 'integer', 'min:0'],
            'action' => ['required', Rule::in(array_keys(AutomationRule::ACTIONS))],
            'channel' => ['nullable', 'required_if:action,send_message', Rule::in(array_keys(Campaign::CHANNELS))],
            'subject' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'required_if:action,send_message', 'string', 'max:1000'],
            'amount' => ['nullable', 'required_if:action,grant_bonus', 'integer', 'min:1', 'max:100000'],
            'delay_minutes' => ['nullable', 'integer', 'min:0', 'max:43200'],
            'cooldown_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'max_per_customer' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        return [
            'name' => $d['name'], 'trigger' => $d['trigger'], 'action' => $d['action'],
            'trigger_config' => isset($d['days']) ? ['days' => (int) $d['days']] : null,
            'conditions' => array_filter(['segments' => $d['segments'] ?? null, 'loyalty_program_id' => $d['loyalty_program_id'] ?? null, 'min_balance' => $d['min_balance'] ?? null]),
            'action_config' => $d['action'] === 'grant_bonus' ? ['amount' => (int) $d['amount']] : ['channel' => $d['channel'], 'subject' => $d['subject'] ?? null, 'message' => $d['message']],
            'delay_minutes' => $d['delay_minutes'] ?? 0, 'cooldown_days' => $d['cooldown_days'] ?? 0,
            'max_per_customer' => $d['max_per_customer'] ?? null, 'is_active' => $request->boolean('is_active'),
        ];
    }
}
