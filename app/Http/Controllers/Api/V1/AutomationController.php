<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\AutomationRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Automatizaciones de la empresa, solo lectura: se crean y editan en el panel (Campañas → Automatizaciones). */
class AutomationController extends ApiController
{
    public function index(Request $request)
    {
        $f = $request->validate(['trigger' => ['nullable', Rule::in(array_keys(AutomationRule::TRIGGERS))], 'is_active' => ['nullable', 'boolean']] + self::PER_PAGE);
        $page = AutomationRule::when($f['trigger'] ?? null, fn ($q, $t) => $q->where('trigger', $t))
            ->when(isset($f['is_active']), fn ($q) => $q->where('is_active', (bool) $f['is_active']))
            ->latest('id')->paginate($f['per_page'] ?? 25);

        return $this->paginated($page, fn ($r) => self::present($r));
    }

    public static function present(AutomationRule $r): array
    {
        return [
            'id' => $r->id, 'name' => $r->name, 'trigger' => $r->trigger, 'trigger_label' => isset(AutomationRule::TRIGGERS[$r->trigger]) ? __(AutomationRule::TRIGGERS[$r->trigger]) : $r->trigger,
            'trigger_config' => $r->trigger_config ?: null, 'action' => $r->action, 'action_label' => isset(AutomationRule::ACTIONS[$r->action]) ? __(AutomationRule::ACTIONS[$r->action]) : $r->action,
            'channel' => $r->action === 'send_message' ? ($r->action_config['channel'] ?? null) : null,
            'is_active' => (bool) $r->is_active, 'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
