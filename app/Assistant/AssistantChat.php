<?php

namespace App\Assistant;

use Anthropic\Core\Exceptions\APIException;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * Un turno de conversación con el asistente, igual en el panel (sesión) y en la app (caché por usuario): límite de
 * preguntas por conversación y por día y negocio, datos del negocio al empezar y errores legibles para quien pregunta.
 */
class AssistantChat
{
    /** Preguntas al día por negocio (tope de costo). */
    public const DAILY_LIMIT = 60;

    public function __construct(private HelpAssistant $assistant) {}

    /**
     * @param  array{context: ?string, messages: list<array{role: string, content: mixed}>}  $chat
     * @return array{context: string, messages: list<array{role: string, content: mixed}>}
     *
     * @throws ValidationException con el motivo en «question»
     */
    public function ask(array $chat, string $question, Tenant $tenant, User $user): array
    {
        if (count($chat['messages']) / 2 >= HelpAssistant::MAX_TURNS) {
            throw ValidationException::withMessages(['question' => __('This conversation reached its limit. Click “New conversation”.')]);
        }
        $key = 'assistant:'.$tenant->id;
        if (RateLimiter::tooManyAttempts($key, self::DAILY_LIMIT)) {
            throw ValidationException::withMessages(['question' => __('Your business reached the maximum number of questions for today. Try again tomorrow.')]);
        }
        RateLimiter::hit($key, 86400);

        $chat['context'] ??= $this->assistant->context($tenant, $user->roleLabel());
        $messages = [...$chat['messages'], ['role' => 'user', 'content' => $question]];
        try {
            $answer = $this->assistant->reply($chat['context'], $messages);
        } catch (APIException|AssistantUnavailable|ClientExceptionInterface $e) {
            report($e);
            throw ValidationException::withMessages(['question' => __('The assistant is not available right now. Try again in a few minutes.')]);
        }
        if ($answer['refused']) {
            throw ValidationException::withMessages(['question' => __('I cannot answer that question. Try asking it another way or check the documentation.')]);
        }
        $messages[] = ['role' => 'assistant', 'content' => $answer['content']];

        return ['context' => $chat['context'], 'messages' => $messages];
    }

    /** Preguntas que le quedan hoy al negocio. */
    public static function remainingToday(Tenant $tenant): int
    {
        return max(0, self::DAILY_LIMIT - RateLimiter::attempts('assistant:'.$tenant->id));
    }
}
