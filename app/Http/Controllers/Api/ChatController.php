<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Public-facing chat endpoint.
 *
 * Acts as a thin proxy between the browser and the Python AI microservice
 * so that the front-end never needs the Gemini key or the service token.
 * Also persists the conversation transcript for support/auditing.
 */
class ChatController extends Controller
{
    public function chat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message'    => 'required|string|max:4000',
            'session_id' => 'nullable|string|max:64',
        ]);

        $session = $this->resolveSession($data['session_id'] ?? null);

        ChatMessage::create([
            'session_id' => $session->id,
            'role'       => 'user',
            'content'    => $data['message'],
        ]);

        $url   = rtrim((string) config('ai.service_url'), '/') . '/v1/chat';
        $token = (string) config('ai.service_token');

        try {
            $resp = Http::timeout((int) config('ai.timeout', 60))
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept'        => 'application/json',
                ])
                ->post($url, [
                    'session_id' => $session->id,
                    'message'    => $data['message'],
                    'user_id'    => Auth::id(),
                ]);
        } catch (\Throwable $e) {
            Audit::log('chat.upstream_error', actorType: 'web', actorId: $session->id, payload: ['error' => $e->getMessage()]);
            return response()->json([
                'error'      => 'AI service unreachable. Please try again shortly.',
                'session_id' => $session->id,
            ], 502);
        }

        if (! $resp->ok()) {
            return response()->json([
                'error'      => 'AI service error',
                'detail'     => $resp->json() ?? $resp->body(),
                'session_id' => $session->id,
            ], $resp->status());
        }

        $payload = $resp->json();
        $reply   = (string) ($payload['reply'] ?? '');

        ChatMessage::create([
            'session_id' => $session->id,
            'role'       => 'assistant',
            'content'    => $reply,
            'tool_calls' => $payload['tool_calls'] ?? null,
            'citations'  => $payload['citations'] ?? null,
        ]);

        return response()->json([
            'session_id' => $session->id,
            'reply'      => $reply,
            'tool_calls' => $payload['tool_calls'] ?? [],
            'citations'  => $payload['citations'] ?? [],
        ]);
    }

    private function resolveSession(?string $sessionId): ChatSession
    {
        if ($sessionId) {
            $existing = ChatSession::find($sessionId);
            if ($existing) {
                return $existing;
            }
        }
        return ChatSession::create([
            'id'      => (string) Str::uuid(),
            'user_id' => Auth::id(),
            'channel' => 'web',
        ]);
    }
}
