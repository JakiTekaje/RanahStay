<?php

namespace App\Http\Controllers;

use App\Exceptions\GroqAssistantUnavailable;
use App\Http\Requests\CreateAiAgentCommandRequest;
use App\Models\User;
use App\Services\AiAgentPlanner;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JsonException;
use UnexpectedValueException;

class AiAgentController extends Controller
{
    public function store(CreateAiAgentCommandRequest $request, AiAgentPlanner $planner): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        try {
            return response()->json(
                $planner->plan($request->validated('command'), $user->getKey()),
                201,
            );
        } catch (GroqAssistantUnavailable) {
            return response()->json([
                'message' => 'Agen belum tersedia. Pastikan GROQ_API_KEY dikonfigurasi pada server.',
            ], 503);
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            $groqError = $exception->response?->json('error.message');

            Log::error('Groq assistant request failed.', [
                'user_id' => $user->getKey(),
                'status' => $status,
                'groq_error' => $groqError,
                'exception' => $exception,
            ]);

            $message = match ($status) {
                401 => 'API key Groq tidak valid. Periksa GROQ_API_KEY di file .env.',
                404 => 'Model Groq yang dipilih tidak tersedia. Periksa GROQ_MODEL di file .env.',
                429 => 'Batas permintaan layanan Groq tercapai. Tunggu sebentar lalu coba lagi.',
                default => 'Agen AI tidak dapat dihubungi. Coba lagi setelah memeriksa koneksi layanan Groq.',
            };

            return response()->json([
                'message' => $message,
            ], 503);
        } catch (ConnectionException $exception) {
            Log::error('Groq assistant connection failed.', [
                'user_id' => $user->getKey(),
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Agen AI tidak dapat dihubungi. Coba lagi setelah memeriksa koneksi layanan Groq.',
            ], 503);
        } catch (JsonException|UnexpectedValueException $exception) {
            Log::warning('Groq assistant returned an invalid plan.', [
                'user_id' => $user->getKey(),
                'exception' => $exception,
            ]);

            return response()->json([
                'message' => 'Agen AI mengembalikan usulan yang tidak valid. Coba lagi dengan perintah yang lebih jelas.',
            ], 502);
        }
    }

    public function approve(Request $request, AiAgentPlanner $planner, string $run): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $validated = $request->validate([
            'proposal_ids' => ['nullable', 'array'],
            'proposal_ids.*' => ['string'],
        ]);

        return response()->json(
            $planner->approve($run, $user->getKey(), $validated['proposal_ids'] ?? null),
        );
    }

    public function reject(Request $request, AiAgentPlanner $planner, string $run): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return response()->json([
            'run' => $planner->reject($run, $user->getKey()),
        ]);
    }
}
