<?php

namespace App\Http\Controllers\Api\Staff;

use App\Assistant\AssistantChat;
use App\Assistant\HelpAssistant;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Asistente con IA en la app móvil: las mismas reglas que el panel (AssistantChat). La conversación se guarda un día en
 * la caché del servidor por usuario y negocio (la app no tiene sesión); a la app solo llega el texto.
 */
class AssistantController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return $this->state($request, $this->conversation($request));
    }

    public function ask(Request $request, AssistantChat $chat): JsonResponse
    {
        abort_unless(HelpAssistant::available(), 404);
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:1000']], [], ['question' => __('question')]);
        $state = $chat->ask($this->conversation($request), $data['question'], tenant(), $request->user());
        Cache::put($this->key($request), $state, now()->addDay());

        return $this->state($request, $state);
    }

    public function reset(Request $request): JsonResponse
    {
        Cache::forget($this->key($request));

        return $this->state($request, ['context' => null, 'messages' => []]);
    }

    private function state(Request $request, array $chat): JsonResponse
    {
        return response()->json(['data' => [
            'available' => HelpAssistant::available(),
            'provider' => HelpAssistant::PROVIDERS[HelpAssistant::provider()],
            'simulated' => HelpAssistant::demo(),
            'messages' => collect($chat['messages'])->map(fn ($m) => ['role' => $m['role'], 'text' => HelpAssistant::plainText($m['content'])])->values(),
            'max_turns' => HelpAssistant::MAX_TURNS,
            'remaining_today' => AssistantChat::remainingToday(tenant()),
            'suggestions' => [
                __('How do I create a 2-for-1 coupon for this weekend?'), __('How do I review a purchase recorded by mistake?'),
                __('Give me 3 reward ideas for my program'), __('Write a message for customers who haven’t come in for a month'),
            ],
        ]]);
    }

    /** @return array{context: ?string, messages: list<array{role: string, content: mixed}>} */
    private function conversation(Request $request): array
    {
        return Cache::get($this->key($request), ['context' => null, 'messages' => []]);
    }

    private function key(Request $request): string
    {
        return 'app-assistant:'.$request->user()->id.':'.tenant()->id;
    }
}
