<?php

namespace App\Http\Controllers\App;

use App\Billing\PlanLimits;
use App\Http\Controllers\Controller;
use App\Marketing\CampaignService;
use App\Models\Branch;
use App\Models\Campaign;
use App\Models\Customer;
use App\Models\LoyaltyProgram;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    public function index()
    {
        return view('app.campaigns.index', ['campaigns' => Campaign::withCount(['recipients as sent_count' => fn ($q) => $q->where('status', 'sent')])->latest()->paginate(20)]);
    }

    public function create(PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'campaigns');

        return view('app.campaigns.form', $this->formData(new Campaign(['channel' => 'wallet', 'holdout_percent' => 10, 'attribution_days' => 14, 'audience' => []])));
    }

    public function store(Request $request, PlanLimits $limits)
    {
        $limits->assertFeature(tenant(), 'campaigns');
        $campaign = new Campaign($this->data($request));
        $campaign->created_by = $request->user()->id;
        $campaign->save();
        audit('campaign.created', $campaign);

        return redirect()->route('app.campaigns.show', $campaign)->with('success', __('Campaign saved as a draft. Review the audience and send it.'));
    }

    public function show(Campaign $campaign, CampaignService $service)
    {
        return view('app.campaigns.show', [
            'campaign' => $campaign,
            'audienceCount' => $campaign->isEditable() ? $service->audience($campaign->audience ?? [], $campaign->channel)->count() : null,
            'performance' => in_array($campaign->status, ['sending', 'sent'], true) ? $service->performance($campaign) : null,
            'gifted' => $service->gifted($campaign),
            'programs' => LoyaltyProgram::pluck('name', 'id'),
            'branches' => Branch::pluck('name', 'id'),
        ]);
    }

    public function edit(Campaign $campaign)
    {
        abort_unless($campaign->isEditable(), 403, __('The campaign has already been sent.'));

        return view('app.campaigns.form', $this->formData($campaign));
    }

    public function update(Request $request, Campaign $campaign)
    {
        abort_unless($campaign->isEditable(), 403);
        $campaign->update($this->data($request));
        audit('campaign.updated', $campaign);

        return redirect()->route('app.campaigns.show', $campaign)->with('success', __('Campaign updated.'));
    }

    public function launch(Request $request, Campaign $campaign, CampaignService $service)
    {
        abort_unless($campaign->isEditable(), 403);
        if ($campaign->channel === 'whatsapp' && ! tenant()->hasFeature('whatsapp')) {
            return back()->with('error', __('Your plan does not include WhatsApp.'));
        }
        if ($campaign->scheduled_at && $campaign->scheduled_at->isFuture()) {
            $campaign->forceFill(['status' => 'scheduled'])->save();
            audit('campaign.scheduled', $campaign);

            return back()->with('success', __('Campaign scheduled for :date.', ['date' => $campaign->scheduled_at->timezone(tenant()->timezone)->format('d/m/Y H:i')]));
        }
        $count = $service->launch($campaign);

        return back()->with('success', __('Sending started for :count recipient(s). Results update as the queue processes the messages.', ['count' => $count]));
    }

    public function cancel(Campaign $campaign)
    {
        abort_unless($campaign->status === 'scheduled' || $campaign->status === 'draft', 403);
        $campaign->forceFill(['status' => 'canceled'])->save();
        audit('campaign.canceled', $campaign);

        return back()->with('success', __('Campaign canceled.'));
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'channel' => ['required', Rule::in(array_keys(Campaign::CHANNELS))],
            'subject' => ['nullable', 'required_if:channel,email', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:1000'],
            'gift_amount' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'segments' => ['nullable', 'array'], 'segments.*' => [Rule::in(array_keys(config('loyalty.rfm_segments')))],
            'tags' => ['nullable', 'string', 'max:200'],
            'loyalty_program_id' => ['nullable', 'integer'],
            'branch_id' => ['nullable', 'integer'],
            'holdout_percent' => ['required', 'integer', 'min:0', 'max:50'],
            'attribution_days' => ['required', 'integer', 'min:1', 'max:90'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ], ['subject.required_if' => __('The subject is required for email.')]);
        // El regalo va a la tarjeta del programa elegido en la audiencia: solo sellos, puntos y cashback aceptan bonos.
        $program = ($data['gift_amount'] ?? null) ? LoyaltyProgram::find($data['loyalty_program_id'] ?? 0) : null;
        if (($data['gift_amount'] ?? null) && ! in_array($program?->engine()->key(), ['stamps', 'points', 'cashback'], true)) {
            throw ValidationException::withMessages(['gift_amount' => __('To give a gift, choose a stamp, points or cashback program in “Has a card from”.')]);
        }

        return collect($data)->only(['name', 'channel', 'subject', 'message', 'gift_amount', 'holdout_percent', 'attribution_days'])->all() + [
            'scheduled_at' => isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at'], tenant()->timezone)->utc() : null,
            'audience' => array_filter([
                'segments' => $data['segments'] ?? null,
                'tags' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? ''))))) ?: null,
                'loyalty_program_id' => $data['loyalty_program_id'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
            ]),
        ];
    }

    private function formData(Campaign $campaign): array
    {
        return [
            'campaign' => $campaign,
            'programs' => LoyaltyProgram::orderBy('name')->pluck('name', 'id'),
            'branches' => Branch::orderBy('name')->pluck('name', 'id'),
            'segmentCounts' => Customer::whereNotNull('rfm_segment')->selectRaw('rfm_segment, COUNT(*) as n')->groupBy('rfm_segment')->pluck('n', 'rfm_segment'),
        ];
    }
}
