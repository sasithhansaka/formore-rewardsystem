<?php

namespace App\Http\Controllers\App;

use App\Assistant\AssistantChat;
use App\Assistant\HelpAssistant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Asistente con IA del panel (Claude u OpenAI, según el proveedor activo). La conversación vive en la sesión del
 * usuario y no se guarda en la base de datos. Las reglas del turno están en AssistantChat (las comparte la app).
 */
class AssistantController extends Controller
{
    /** Preguntas al día por negocio (tope de costo). */
    public const DAILY_LIMIT = AssistantChat::DAILY_LIMIT;

    public function index(Request $request)
    {
        abort_unless(HelpAssistant::available(), 404);

        return view('app.assistant', ['messages' => $this->conversation($request)['messages'], 'max' => HelpAssistant::MAX_TURNS]);
    }

    public function ask(Request $request, AssistantChat $chat)
    {
        abort_unless(HelpAssistant::available(), 404);
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:1000']], [], ['question' => __('question')]);
        $state = $chat->ask($this->conversation($request), $data['question'], tenant(), $request->user());
        $request->session()->put('assistant', ['tenant_id' => tenant()->id] + $state);

        return redirect()->route('app.assistant');
    }

    public function reset(Request $request)
    {
        $request->session()->forget('assistant');

        return redirect()->route('app.assistant');
    }

    /** @return array{context: ?string, messages: list<array{role: string, content: mixed}>} */
    private function conversation(Request $request): array
    {
        $chat = $request->session()->get('assistant');

        // Al cambiar de negocio (agencias) empieza una conversación nueva.
        return ($chat['tenant_id'] ?? null) === tenant()->id ? $chat : ['context' => null, 'messages' => []];
    }
}
