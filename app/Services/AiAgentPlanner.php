<?php

namespace App\Services;

use App\Exceptions\GroqAssistantUnavailable;
use App\Models\AiAgentRun;
use App\Models\Booking;
use App\Models\PropertySetting;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use UnexpectedValueException;

class AiAgentPlanner
{
    private const MAX_TOOL_ITERATIONS = 6;

    private const HEAVY_RAIN_KEYWORDS = ['hujan lebat', 'hujan sangat lebat', 'hujan ekstrem'];

    public function __construct(
        private LiveRiskDataService $riskDataService,
        private BmkgWeatherAlertMonitor $alertMonitor,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function plan(string $command, int $userId): array
    {
        $apiKey = trim((string) config('services.groq.api_key'));

        if ($apiKey === '') {
            throw new GroqAssistantUnavailable('GROQ_API_KEY is not configured.');
        }

        $model = (string) config('services.groq.model', 'openai/gpt-oss-20b');
        $baseUrl = rtrim((string) config('services.groq.base_url', 'https://api.groq.com/openai/v1'), '/');

        $today = now()->timezone('Asia/Jakarta');
        $tomorrow = $today->copy()->addDay();

        $steps = [];
        $messages = [
            [
                'role' => 'system',
                'content' => $this->systemPrompt($today->toDateString(), $tomorrow->toDateString()),
            ],
            [
                'role' => 'user',
                'content' => $command,
            ],
        ];

        $finalContent = null;

        for ($iteration = 0; $iteration < self::MAX_TOOL_ITERATIONS; $iteration++) {
            $requestPayload = [
                'model' => $model,
                'messages' => $messages,
                'tools' => $this->toolDefinitions(),
                'tool_choice' => 'auto',
                'temperature' => 0.2,
                'max_completion_tokens' => 2000,
            ];

            if (str_starts_with($model, 'openai/gpt-oss')) {
                $requestPayload['reasoning_effort'] = 'low';
            }

            $response = $this->callGroq($baseUrl, $apiKey, $requestPayload);

            $payload = $response->json();
            $assistantMessage = $payload['choices'][0]['message'] ?? null;

            if (! is_array($assistantMessage)) {
                throw new UnexpectedValueException('Groq response did not include an assistant message.');
            }

            $toolCalls = $assistantMessage['tool_calls'] ?? [];

            if (is_array($toolCalls) && $toolCalls !== []) {
                $normalizedToolCalls = [];
                $toolMessages = [];

                foreach ($toolCalls as $toolCall) {
                    if (! is_array($toolCall)) {
                        continue;
                    }

                    $toolCallId = (string) ($toolCall['id'] ?? Str::uuid()->toString());
                    $toolName = (string) ($toolCall['function']['name'] ?? '');
                    $arguments = $this->decodeToolArguments($toolCall['function']['arguments'] ?? '{}');

                    $normalizedToolCalls[] = [
                        'id' => $toolCallId,
                        'type' => (string) ($toolCall['type'] ?? 'function'),
                        'function' => [
                            'name' => $toolName,
                            'arguments' => json_encode((object) $arguments, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        ],
                    ];

                    [$toolResult, $step] = $this->executeTool($toolName, $arguments, count($steps) + 1);
                    $steps[] = $step;

                    $toolMessages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $toolCallId,
                        'name' => $toolName,
                        'content' => json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    ];
                }

                if ($normalizedToolCalls === []) {
                    break;
                }

                $messages[] = [
                    'role' => 'assistant',
                    'content' => $assistantMessage['content'] ?? null,
                    'tool_calls' => $normalizedToolCalls,
                ];

                foreach ($toolMessages as $toolMessage) {
                    $messages[] = $toolMessage;
                }

                continue;
            }

            $content = $assistantMessage['content'] ?? null;

            if (! is_string($content) || trim($content) === '') {
                break;
            }

            $finalContent = $content;
            break;
        }

        if ($finalContent === null) {
            $finalPayload = [
                'model' => $model,
                'messages' => array_merge($messages, [[
                    'role' => 'user',
                    'content' => 'Susun jawaban akhir hanya dalam JSON valid dengan kunci "summary" dan "proposals" berdasarkan hasil pemeriksaan tool sebelumnya.',
                ]]),
                'response_format' => ['type' => 'json_object'],
                'temperature' => 0.1,
                'max_completion_tokens' => 2000,
            ];

            if (str_starts_with($model, 'openai/gpt-oss')) {
                $finalPayload['reasoning_effort'] = 'low';
            }

            $response = $this->callGroq($baseUrl, $apiKey, $finalPayload);

            $finalContent = (string) ($response->json('choices.0.message.content') ?? '');
        }

        $parsed = $this->parsePlanWithRecovery($finalContent, $messages, $baseUrl, $apiKey, $model);
        $proposals = $this->validateAndEnrichProposals($parsed['proposals'], $steps);
        $summary = $parsed['summary'];

        $steps[] = [
            'id' => 'step-'.(count($steps) + 1),
            'tool' => 'compose_proposal',
            'label' => 'Menyusun usulan tindakan',
            'status' => 'completed',
            'input' => [],
            'summary' => count($proposals) > 0
                ? sprintf('Berhasil menyusun %d usulan tindakan. Menunggu persetujuan operator sebelum dieksekusi.', count($proposals))
                : 'Tidak ada tindakan langsung yang diusulkan berdasarkan kondisi saat ini.',
            'details' => ['proposal_count' => count($proposals)],
            'duration_ms' => 0,
            'timestamp' => now()->toIso8601String(),
        ];

        $run = AiAgentRun::query()->create([
            'user_id' => $userId,
            'command' => $command,
            'status' => 'pending_approval',
            'summary' => $summary,
            'model' => $model,
            'steps' => $steps,
            'proposals' => $proposals,
            'execution_results' => [],
        ]);

        return $run->toFrontendArray();
    }

    /**
     * @param  array<int, string>|null  $selectedProposalIds
     * @return array{run: array<string, mixed>, contacts: array<int, array<string, mixed>>}
     */
    public function approve(string $runId, int $userId, ?array $selectedProposalIds = null): array
    {
        return DB::transaction(function () use ($runId, $userId, $selectedProposalIds): array {
            $run = AiAgentRun::query()
                ->whereKey($runId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($run === null) {
                abort(404);
            }

            if ($run->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'run' => 'Usulan agen ini sudah pernah diproses sebelumnya.',
                ]);
            }

            $proposals = $run->proposals ?? [];
            $selectedSet = $selectedProposalIds !== null && $selectedProposalIds !== []
                ? array_flip($selectedProposalIds)
                : null;
            $propertySettings = $this->propertySettings();

            $contacts = [];
            $executionResults = [];
            $steps = $run->steps ?? [];

            foreach ($proposals as $proposal) {
                $proposalId = (string) ($proposal['id'] ?? '');

                if ($selectedSet !== null && ! isset($selectedSet[$proposalId])) {
                    $executionResults[] = [
                        'proposal_id' => $proposalId,
                        'action_type' => $proposal['action_type'] ?? 'monitor',
                        'booking_code' => $proposal['booking_code'] ?? null,
                        'status' => 'skipped',
                        'message' => 'Dilewati oleh operator saat persetujuan.',
                    ];

                    continue;
                }

                $actionType = (string) ($proposal['action_type'] ?? 'monitor');

                if ($actionType === 'confirm_disaster_mode') {
                    $bmkgStatus = $this->alertMonitor->refresh();

                    if ($bmkgStatus['status'] === 'available' && $bmkgStatus['alerts'] !== []) {
                        $propertySettings->forceFill([
                            'disaster_mode_active' => true,
                            'disaster_mode_confirmed_at' => now(),
                            'disaster_mode_confirmed_by' => $userId,
                            'property_access_reopened' => false,
                        ])->save();

                        $executionResults[] = [
                            'proposal_id' => $proposalId,
                            'action_type' => $actionType,
                            'booking_code' => null,
                            'status' => 'executed',
                            'message' => 'Mode bencana dikonfirmasi dan diaktifkan berdasarkan peringatan BMKG aktif.',
                        ];
                    } else {
                        $executionResults[] = [
                            'proposal_id' => $proposalId,
                            'action_type' => $actionType,
                            'booking_code' => null,
                            'status' => 'warning',
                            'message' => 'Mode bencana tidak diaktifkan karena peringatan BMKG aktif tidak tersedia saat konfirmasi.',
                        ];
                    }

                    continue;
                }

                if ($actionType === 'monitor') {
                    $executionResults[] = [
                        'proposal_id' => $proposalId,
                        'action_type' => $actionType,
                        'booking_code' => $proposal['booking_code'] ?? null,
                        'status' => 'acknowledged',
                        'message' => 'Dicatat untuk pemantauan tanpa perubahan booking.',
                    ];

                    continue;
                }

                $bookingId = $proposal['booking_id'] ?? null;

                if ($bookingId === null) {
                    continue;
                }

                $booking = Booking::query()
                    ->with(['guest:id,name,phone', 'room:id,name'])
                    ->find($bookingId);

                if ($booking === null) {
                    $executionResults[] = [
                        'proposal_id' => $proposalId,
                        'action_type' => $actionType,
                        'booking_code' => $proposal['booking_code'] ?? null,
                        'status' => 'warning',
                        'message' => 'Booking tidak ditemukan lagi di database.',
                    ];

                    continue;
                }

                $actionUrl = null;
                $actionLinkStatus = 'unavailable';

                if ($booking->status === 'confirmed' && $booking->public_action_used_at === null) {
                    $actionPath = URL::temporarySignedRoute(
                        'public.booking-actions.show',
                        now()->addHours((int) $propertySettings->public_action_link_hours),
                        [
                            'booking' => $booking->getKey(),
                            'token' => $booking->token,
                        ],
                        absolute: false,
                    );
                    $actionUrl = URL::to($actionPath);
                    $actionLinkStatus = 'ready';
                } elseif ($booking->changeRequests()->where('status', 'pending')->exists()) {
                    $actionLinkStatus = 'pending_request';
                } elseif ($booking->public_action_used_at !== null) {
                    $actionLinkStatus = 'already_used';
                }

                $message = $this->sanitizeWhatsAppMessage((string) ($proposal['whatsapp_message'] ?? ''));

                if ($message === '') {
                    $message = sprintf(
                        'Halo %s, kami dari %s ingin mengonfirmasi kesiapan perjalanan untuk booking %s (%s).',
                        $booking->guest->name,
                        $propertySettings->property_name,
                        $booking->code,
                        $booking->check_in,
                    );
                }

                if ($actionUrl !== null && ! str_contains($message, $actionUrl)) {
                    $message .= "\n\nJika ingin mengajukan pembatalan atau reschedule, gunakan tautan berikut:\n".$actionUrl;
                }

                $whatsappUrl = $booking->guest->whatsappUrl($message);
                $bookingUrl = route('bookings.show', $booking);
                $invoiceUrl = $booking->publicInvoiceUrl();

                $contact = [
                    'proposal_id' => $proposalId,
                    'booking_id' => $booking->getKey(),
                    'booking_code' => $booking->code,
                    'booking_url' => $bookingUrl,
                    'invoice_url' => $invoiceUrl,
                    'guest_name' => $booking->guest->name,
                    'guest_phone' => $booking->guest->phone,
                    'room_name' => $booking->room->name,
                    'action_type' => $actionType,
                    'action_link_status' => $actionLinkStatus,
                    'action_url' => $actionUrl,
                    'message' => $message,
                    'whatsapp_url' => $whatsappUrl,
                ];

                $contacts[] = $contact;
                $executionResults[] = [
                    'proposal_id' => $proposalId,
                    'action_type' => $actionType,
                    'booking_code' => $booking->code,
                    'status' => 'executed',
                    'message' => $whatsappUrl !== null
                        ? 'Draf pesan WhatsApp dan tautan tindakan siap dikirim ke tamu.'
                        : 'Draf pesan siap disalin (nomor WhatsApp tamu belum valid untuk tautan wa.me).',
                    'booking_url' => $bookingUrl,
                    'invoice_url' => $invoiceUrl,
                    'action_url' => $actionUrl,
                    'whatsapp_url' => $whatsappUrl,
                ];
            }

            $executedCount = count(array_filter(
                $executionResults,
                fn (array $item): bool => $item['status'] === 'executed',
            ));

            $steps[] = [
                'id' => 'step-'.(count($steps) + 1),
                'tool' => 'operator_approval',
                'label' => 'Disetujui & dieksekusi operator',
                'status' => 'completed',
                'input' => ['selected_proposals' => $selectedProposalIds],
                'summary' => sprintf(
                    'Operator menyetujui usulan. %d tindakan dijalankan dan %d kontak tamu disiapkan.',
                    $executedCount,
                    count($contacts),
                ),
                'details' => [
                    'executed_count' => $executedCount,
                    'contact_count' => count($contacts),
                ],
                'duration_ms' => 0,
                'timestamp' => now()->toIso8601String(),
            ];

            $run->forceFill([
                'status' => 'approved',
                'steps' => $steps,
                'execution_results' => $executionResults,
                'approved_at' => now(),
                'approved_by' => $userId,
            ])->save();

            return [
                'run' => $run->toFrontendArray(),
                'contacts' => $contacts,
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function reject(string $runId, int $userId): array
    {
        return DB::transaction(function () use ($runId, $userId): array {
            $run = AiAgentRun::query()
                ->whereKey($runId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if ($run === null) {
                abort(404);
            }

            if ($run->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'run' => 'Usulan agen ini sudah pernah diproses sebelumnya.',
                ]);
            }

            $steps = $run->steps ?? [];
            $steps[] = [
                'id' => 'step-'.(count($steps) + 1),
                'tool' => 'operator_rejection',
                'label' => 'Usulan ditolak operator',
                'status' => 'warning',
                'input' => [],
                'summary' => 'Operator menolak usulan ini. Tidak ada perubahan yang diterapkan.',
                'details' => [],
                'duration_ms' => 0,
                'timestamp' => now()->toIso8601String(),
            ];

            $run->forceFill([
                'status' => 'rejected',
                'steps' => $steps,
                'approved_at' => now(),
                'approved_by' => $userId,
            ])->save();

            return $run->toFrontendArray();
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentForUser(int $userId, int $limit = 5): array
    {
        /** @var Collection<int, AiAgentRun> $runs */
        $runs = AiAgentRun::query()
            ->where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->get();

        return $runs->map(fn (AiAgentRun $run): array => $run->toFrontendArray())->all();
    }

    private function systemPrompt(string $today, string $tomorrow): string
    {
        return <<<PROMPT
Kamu adalah Agen AI Operasional RanahStay (Bahasa Indonesia).
Tanggal hari ini (Asia/Jakarta): {$today}.
Tanggal besok: {$tomorrow}.

Tugasmu membantu operator penginapan memahami kondisi operasional, menjawab pertanyaan seputar booking/tamu/kamar/cuaca/kebijakan, dan menyusun usulan tindakan yang perlu disetujui operator.

Cara memahami perintah:
- Pahami maksud perintah secara bebas; perintah TIDAK harus sama dengan contoh yang tersedia.
- Panggil hanya tool yang relevan dengan perintah. Jangan memanggil semua tool jika tidak diperlukan.
  * Cuaca, peringatan BMKG, atau status mode bencana -> check_weather_and_alerts
  * Booking pada rentang tanggal tertentu -> find_affected_bookings
  * Booking berdasarkan kode, nama/nomor tamu, status, atau semua booking -> search_bookings
  * Laporan keuangan, pendapatan, keuntungan, atau ringkasan booking bulanan -> get_financial_report
  * Ketersediaan kamar -> check_room_availability
  * Kebijakan refund/reschedule -> get_property_policy
- Jika perintah hanya meminta informasi (misalnya daftar booking, kamar kosong, status peringatan, ringkasan kondisi), jawab lengkap di "summary" dan biarkan "proposals" kosong bila tidak ada tindakan yang perlu disetujui.
- Jika perintah meminta data atau tindakan yang tidak tersedia di tool/sistem (di luar operasional penginapan atau data tidak ditemukan), jelaskan dengan sopan di "summary" bahwa informasi/tindakan tersebut tidak tersedia, jangan mengarang jawaban, dan isi "proposals" dengan array kosong.
- Untuk pertanyaan tentang pendapatan atau keuntungan, WAJIB panggil `get_financial_report` lalu sampaikan angka `gross_revenue` sebagai pendapatan kotor dari booking pada periode tersebut. Jelaskan bahwa laba bersih belum dapat dihitung karena sistem belum menyimpan data biaya operasional; jangan menjawab bahwa laporan keuangan sama sekali tidak tersedia.
- Jangan menolak perintah hanya karena tidak ada di contoh; selalu berikan jawaban yang relevan berdasarkan hasil tool atau jelaskan keterbatasannya dengan jelas.

Aturan usulan:
- Kamu TIDAK BOLEH menganggap peringatan BMKG tingkat provinsi otomatis mengaktifkan mode bencana. Jika `disaster_mode_active` masih `false` padahal ada peringatan BMKG aktif, usulkan aksi `confirm_disaster_mode` (dengan `booking_id: null`) agar operator memeriksa dan mengonfirmasi secara manual.
- Jika hasil `check_weather_and_alerts` menunjukkan `heavy_rain_risk.detected` bernilai `true`, BMKG memperingatkan hujan lebat yang berpotensi bencana alam. Untuk setiap booking yang `check_in`-nya sama dengan salah satu `heavy_rain_risk.dates`, buat usulan `recommend_reschedule` berprioritas `high` dengan `suggested_check_in` = tanggal check-in tamu + 1 hari dan `suggested_check_out` = tanggal check-out asli + 1 hari.
- `whatsapp_message` untuk pengingat hujan lebat wajib menginformasikan bahwa cuaca di provinsi akan hujan lebat pada tanggal check-in tamu (tulis tanggal dalam Bahasa Indonesia, contoh "30 Desember") dan menyarankan menggeser check-in ke tanggal berikutnya (contoh "31 Desember").
- Jangan pernah menulis placeholder link atau URL karangan seperti `[link]`, `[tautan]`, atau `https://...` di `whatsapp_message`; sistem otomatis menambahkan tautan konfirmasi resmi di akhir pesan saat usulan disetujui.
- Semua usulan hanya berupa draf untuk disetujui operator terlebih dahulu.
- Hanya gunakan `booking_id` dan `suggested_room_id` yang benar-benar dikembalikan oleh tool. Jangan mengarang ID, nama tamu, kode booking, atau tanggal.
- Setelah pengecekan selesai, balas HANYA dengan satu objek JSON valid tanpa teks tambahan:
{
  "summary": "Ringkasan singkat situasi atau jawaban atas perintah operator dalam Bahasa Indonesia.",
  "proposals": [
    {
      "booking_id": 123,
      "action_type": "send_action_link | recommend_reschedule | confirm_disaster_mode | monitor",
      "priority": "high | medium | low",
      "reason": "Alasan spesifik berbasis hasil tool.",
      "suggested_check_in": "YYYY-MM-DD atau null",
      "suggested_check_out": "YYYY-MM-DD atau null",
      "suggested_room_id": null,
      "whatsapp_message": "Draf pesan singkat dan sopan dalam Bahasa Indonesia untuk tamu (tanpa placeholder link)."
    }
  ]
}
PROMPT;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function toolDefinitions(): array
    {
        return [
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_weather_and_alerts',
                    'description' => sprintf(
                        'Mengecek peringatan cuaca aktif BMKG, kondisi cuaca terkini dan prakiraan besok di %s, serta status konfirmasi mode bencana.',
                        $this->propertySettings()->resolvedLocation()['label'],
                    ),
                    'parameters' => [
                        'type' => 'object',
                        'properties' => (object) [],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'find_affected_bookings',
                    'description' => 'Mencari booking aktif (confirmed atau checked_in) yang bertumpang tindih dengan rentang tanggal tertentu.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'start_date' => [
                                'type' => 'string',
                                'description' => 'Tanggal mulai pencarian (YYYY-MM-DD).',
                            ],
                            'end_date' => [
                                'type' => 'string',
                                'description' => 'Tanggal akhir pencarian inklusif (YYYY-MM-DD).',
                            ],
                        ],
                        'required' => ['start_date', 'end_date'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'search_bookings',
                    'description' => 'Mencari booking berdasarkan kata kunci (kode booking, nama tamu, atau nomor tamu), status, dan/atau rentang tanggal. Semua parameter opsional; berguna untuk pertanyaan umum tentang booking.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'keyword' => [
                                'type' => 'string',
                                'description' => 'Opsional: kode booking, nama tamu, atau nomor tamu.',
                            ],
                            'status' => [
                                'type' => 'string',
                                'description' => 'Opsional: confirmed, checked_in, cancelled, checked_out, atau all.',
                            ],
                            'start_date' => [
                                'type' => 'string',
                                'description' => 'Opsional: tanggal mulai rentang (YYYY-MM-DD).',
                            ],
                            'end_date' => [
                                'type' => 'string',
                                'description' => 'Opsional: tanggal akhir rentang inklusif (YYYY-MM-DD).',
                            ],
                            'limit' => [
                                'type' => 'integer',
                                'description' => 'Opsional: jumlah maksimal hasil (1-25, default 10).',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_financial_report',
                    'description' => 'Membaca laporan keuangan dari data booking untuk periode tertentu: jumlah booking per status, pendapatan kotor dari booking confirmed/checked_in/checked_out, nilai booking dibatalkan, rata-rata per booking, dan rincian per kamar. Default periode bulan berjalan (Asia/Jakarta). Tidak tersedia data biaya operasional sehingga laba bersih tidak dapat dihitung.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'month' => [
                                'type' => 'integer',
                                'description' => 'Opsional: bulan 1-12.',
                            ],
                            'year' => [
                                'type' => 'integer',
                                'description' => 'Opsional: tahun 4 digit.',
                            ],
                            'start_date' => [
                                'type' => 'string',
                                'description' => 'Opsional: tanggal mulai periode (YYYY-MM-DD).',
                            ],
                            'end_date' => [
                                'type' => 'string',
                                'description' => 'Opsional: tanggal akhir periode inklusif (YYYY-MM-DD).',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_room_availability',
                    'description' => 'Mengecek kamar aktif yang tersedia pada rentang tanggal check-in sampai check-out.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'check_in' => [
                                'type' => 'string',
                                'description' => 'Tanggal check-in (YYYY-MM-DD).',
                            ],
                            'check_out' => [
                                'type' => 'string',
                                'description' => 'Tanggal check-out (YYYY-MM-DD).',
                            ],
                            'exclude_booking_id' => [
                                'type' => 'integer',
                                'description' => 'Opsional: ID booking yang sedang dievaluasi agar tidak dianggap bentrok dengan dirinya sendiri.',
                            ],
                        ],
                        'required' => ['check_in', 'check_out'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_property_policy',
                    'description' => 'Membaca kebijakan penginapan saat ini: persentase refund, batas reschedule, dan status mode bencana.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => (object) [],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function executeTool(string $toolName, array $arguments, int $stepNumber): array
    {
        $startedAt = hrtime(true);

        [$label, $result, $summary, $status, $details] = match ($toolName) {
            'check_weather_and_alerts' => $this->runWeatherTool(),
            'find_affected_bookings' => $this->runBookingsTool($arguments),
            'search_bookings' => $this->runSearchBookingsTool($arguments),
            'get_financial_report' => $this->runFinancialReportTool($arguments),
            'check_room_availability' => $this->runRoomAvailabilityTool($arguments),
            'get_property_policy' => $this->runPolicyTool(),
            default => [
                'Tool tidak dikenal',
                ['error' => 'Tool tidak dikenali: '.$toolName],
                'Agen mencoba memanggil tool yang tidak dikenal.',
                'warning',
                ['tool' => $toolName],
            ],
        };

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        return [
            $result,
            [
                'id' => 'step-'.$stepNumber,
                'tool' => $toolName,
                'label' => $label,
                'status' => $status,
                'input' => $arguments,
                'summary' => $summary,
                'details' => $details,
                'duration_ms' => $durationMs,
                'timestamp' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runWeatherTool(): array
    {
        $snapshot = $this->riskDataService->snapshot();
        $alertCount = count($snapshot['alerts']);
        $bmkgAvailable = $snapshot['bmkg_status'] === 'available';
        $weather = $snapshot['weather'];
        $tomorrow = $weather['tomorrow'] ?? null;
        $heavyRainRisk = $this->heavyRainRisk($this->propertySettings());

        $parts = [];
        if (! $bmkgAvailable) {
            $parts[] = 'Peringatan BMKG sedang tidak tersedia.';
        } elseif ($alertCount > 0) {
            $parts[] = sprintf('%d peringatan BMKG aktif di %s.', $alertCount, $snapshot['property_province']);
            $parts[] = $snapshot['disaster_mode_active']
                ? 'Mode bencana sudah dikonfirmasi operator.'
                : 'Mode bencana BELUM dikonfirmasi operator.';
        } else {
            $parts[] = sprintf('Tidak ada peringatan BMKG aktif di %s.', $snapshot['property_province']);
        }

        if ($weather['available']) {
            $parts[] = sprintf(
                'Cuaca terkini di %s: %s, suhu %s°C, kelembapan %d%%, angin %s km/jam.',
                $snapshot['location'],
                $weather['condition'],
                number_format((float) $weather['temperature'], 1, ',', '.'),
                (int) $weather['humidity'],
                number_format((float) $weather['wind_speed'], 1, ',', '.'),
            );
        } else {
            $parts[] = sprintf('Data cuaca terkini di %s belum tersedia.', $snapshot['location']);
        }

        if (is_array($tomorrow)) {
            $parts[] = sprintf(
                'Prakiraan besok (%s): %s%s.',
                $tomorrow['date'],
                $tomorrow['condition'],
                $tomorrow['precipitation_probability'] !== null
                    ? ' (peluang hujan '.$tomorrow['precipitation_probability'].'%)'
                    : '',
            );
        }

        if ($heavyRainRisk['detected']) {
            $parts[] = sprintf(
                'Peringatan hujan lebat berpotensi bencana alam terdeteksi di %s untuk tanggal %s; tamu yang check-in pada tanggal tersebut perlu diingatkan dan disarankan menggeser check-in ke H+1.',
                $heavyRainRisk['province'],
                implode(', ', array_map(
                    fn (string $date): string => $this->formatIndonesianDate($date),
                    $heavyRainRisk['dates'],
                )),
            );
        }

        $status = (! $bmkgAvailable || ($alertCount > 0 && ! $snapshot['disaster_mode_active']))
            ? 'warning'
            : 'completed';

        $compactResult = [
            'location' => $snapshot['location'],
            'province' => $snapshot['property_province'],
            'bmkg_status' => $snapshot['bmkg_status'],
            'alert_count' => $alertCount,
            'alerts' => array_map(
                fn (array $a): array => [
                    'title' => Str::limit($a['title'], 120),
                    'description' => Str::limit($a['description'], 220),
                ],
                array_slice($snapshot['alerts'], 0, 3),
            ),
            'disaster_mode_active' => $snapshot['disaster_mode_active'],
            'weather' => $weather['available']
                ? [
                    'condition' => $weather['condition'],
                    'temperature' => $weather['temperature'],
                    'humidity' => $weather['humidity'],
                    'wind_speed' => $weather['wind_speed'],
                    'precipitation' => $weather['precipitation'],
                ]
                : null,
            'risk' => $snapshot['risk'],
            'tomorrow' => $tomorrow,
            'heavy_rain_risk' => $heavyRainRisk,
        ];

        return [
            'Mengecek peringatan BMKG & cuaca',
            $compactResult,
            implode(' ', $parts),
            $status,
            [
                'location' => $snapshot['location'],
                'bmkg_status' => $snapshot['bmkg_status'],
                'alert_count' => $alertCount,
                'alerts' => array_map(fn (array $a): string => $a['title'], $snapshot['alerts']),
                'disaster_mode_active' => $snapshot['disaster_mode_active'],
                'weather' => $compactResult['weather'],
                'tomorrow' => $tomorrow,
                'heavy_rain_risk' => $heavyRainRisk,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runBookingsTool(array $arguments): array
    {
        $tomorrow = now()->timezone('Asia/Jakarta')->addDay()->toDateString();
        $startDate = $this->normalizeDate($arguments['start_date'] ?? null, $tomorrow);
        $endDate = $this->normalizeDate($arguments['end_date'] ?? null, $startDate);

        if ($endDate < $startDate) {
            $endDate = $startDate;
        }

        $inclusiveEndExclusive = CarbonImmutable::parse($endDate)->addDay()->toDateString();

        $bookings = Booking::query()
            ->with(['guest:id,name,phone', 'room:id,name,capacity,price'])
            ->withExists(['changeRequests as has_pending_request' => fn ($query) => $query->where('status', 'pending')])
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->whereDate('check_in', '<', $inclusiveEndExclusive)
            ->whereDate('check_out', '>', $startDate)
            ->orderBy('check_in')
            ->limit(25)
            ->get()
            ->map(fn (Booking $booking): array => [
                'booking_id' => $booking->getKey(),
                'code' => $booking->code,
                'guest_name' => $booking->guest->name,
                'guest_phone' => $booking->guest->phone,
                'room_id' => $booking->room_id,
                'room_name' => $booking->room->name,
                'room_capacity' => (int) $booking->room->capacity,
                'check_in' => $booking->check_in,
                'check_out' => $booking->check_out,
                'total' => (float) $booking->total,
                'status' => $booking->status,
                'has_pending_request' => (bool) $booking->has_pending_request,
                'has_unused_action_link' => $booking->status === 'confirmed' && $booking->public_action_used_at === null,
            ])
            ->values()
            ->all();

        $count = count($bookings);
        $summary = $count > 0
            ? sprintf(
                'Ditemukan %d booking aktif pada rentang %s s.d. %s: %s.',
                $count,
                $startDate,
                $endDate,
                implode(', ', array_map(fn (array $b): string => $b['code'].' ('.$b['guest_name'].')', array_slice($bookings, 0, 5))),
            )
            : sprintf('Tidak ditemukan booking aktif pada rentang %s s.d. %s.', $startDate, $endDate);

        return [
            'Mencari booking terdampak',
            [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'count' => $count,
                'bookings' => $bookings,
            ],
            $summary,
            'completed',
            [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'count' => $count,
                'codes' => array_map(fn (array $b): string => $b['code'], $bookings),
                'bookings' => array_map(fn (array $b): array => [
                    'code' => $b['code'],
                    'guest_name' => $b['guest_name'],
                    'room_name' => $b['room_name'],
                    'check_in' => $b['check_in'],
                    'check_out' => $b['check_out'],
                    'status' => $b['status'],
                ], $bookings),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runSearchBookingsTool(array $arguments): array
    {
        $keyword = trim((string) ($arguments['keyword'] ?? ''));
        $status = trim((string) ($arguments['status'] ?? 'all'));
        $allowedStatuses = ['confirmed', 'checked_in', 'cancelled', 'checked_out'];
        $limit = isset($arguments['limit']) && is_numeric($arguments['limit'])
            ? max(1, min(25, (int) $arguments['limit']))
            : 10;
        $startDate = $this->optionalDate($arguments['start_date'] ?? null);
        $endDate = $this->optionalDate($arguments['end_date'] ?? null);

        $query = Booking::query()
            ->with(['guest:id,name,phone', 'room:id,name,capacity,price'])
            ->withExists(['changeRequests as has_pending_request' => fn ($query) => $query->where('status', 'pending')]);

        if ($status !== '' && $status !== 'all' && in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        }

        if ($keyword !== '') {
            $query->where(function ($query) use ($keyword): void {
                $query->where('code', 'like', '%'.$keyword.'%')
                    ->orWhereHas('guest', fn ($guestQuery) => $guestQuery
                        ->where('name', 'like', '%'.$keyword.'%')
                        ->orWhere('phone', 'like', '%'.$keyword.'%'));
            });
        }

        if ($startDate !== null) {
            $query->whereDate('check_out', '>', $startDate);
        }

        if ($endDate !== null) {
            $query->whereDate('check_in', '<', CarbonImmutable::parse($endDate)->addDay()->toDateString());
        }

        $bookings = $query
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Booking $booking): array => [
                'booking_id' => $booking->getKey(),
                'code' => $booking->code,
                'guest_name' => $booking->guest->name,
                'guest_phone' => $booking->guest->phone,
                'room_id' => $booking->room_id,
                'room_name' => $booking->room->name,
                'check_in' => $booking->check_in,
                'check_out' => $booking->check_out,
                'total' => (float) $booking->total,
                'status' => $booking->status,
                'has_pending_request' => (bool) $booking->has_pending_request,
            ])
            ->values()
            ->all();

        $count = count($bookings);
        $totalAmount = array_sum(array_map(fn (array $booking): float => $booking['total'], $bookings));
        $filterParts = [];

        if ($keyword !== '') {
            $filterParts[] = 'kata kunci "'.$keyword.'"';
        }

        if ($status !== '' && $status !== 'all') {
            $filterParts[] = 'status '.$status;
        }

        if ($startDate !== null || $endDate !== null) {
            $filterParts[] = sprintf('rentang %s s.d. %s', $startDate ?? '-', $endDate ?? '-');
        }

        $filterLabel = $filterParts === [] ? '' : ' dengan '.implode(', ', $filterParts);
        $summary = $count > 0
            ? sprintf(
                'Ditemukan %d booking%s senilai total Rp%s: %s.',
                $count,
                $filterLabel,
                number_format($totalAmount, 0, ',', '.'),
                implode(', ', array_map(fn (array $b): string => $b['code'].' ('.$b['guest_name'].')', array_slice($bookings, 0, 5))),
            )
            : sprintf('Tidak ditemukan booking yang cocok%s.', $filterLabel);

        return [
            'Mencari data booking',
            [
                'keyword' => $keyword !== '' ? $keyword : null,
                'status' => $status !== '' ? $status : 'all',
                'start_date' => $startDate,
                'end_date' => $endDate,
                'count' => $count,
                'total_amount' => $totalAmount,
                'bookings' => $bookings,
            ],
            $summary,
            'completed',
            [
                'keyword' => $keyword !== '' ? $keyword : null,
                'status' => $status !== '' ? $status : 'all',
                'start_date' => $startDate,
                'end_date' => $endDate,
                'count' => $count,
                'total_amount' => $totalAmount,
                'codes' => array_map(fn (array $b): string => $b['code'], $bookings),
                'bookings' => array_map(fn (array $b): array => [
                    'code' => $b['code'],
                    'guest_name' => $b['guest_name'],
                    'room_name' => $b['room_name'],
                    'check_in' => $b['check_in'],
                    'check_out' => $b['check_out'],
                    'status' => $b['status'],
                ], $bookings),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runFinancialReportTool(array $arguments): array
    {
        $today = now()->timezone('Asia/Jakarta');
        $startInput = $this->optionalDate($arguments['start_date'] ?? null);
        $endInput = $this->optionalDate($arguments['end_date'] ?? null);

        if ($startInput !== null || $endInput !== null) {
            $start = CarbonImmutable::parse($startInput ?? $today->startOfMonth()->toDateString(), 'Asia/Jakarta');
            $end = $endInput !== null
                ? CarbonImmutable::parse($endInput, 'Asia/Jakarta')
                : $start->endOfMonth();
        } else {
            $month = isset($arguments['month']) && is_numeric($arguments['month'])
                ? max(1, min(12, (int) $arguments['month']))
                : (int) $today->month;
            $year = isset($arguments['year']) && is_numeric($arguments['year'])
                ? max(2000, min(2100, (int) $arguments['year']))
                : (int) $today->year;
            $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta')->startOfMonth();
            $end = $start->endOfMonth();
        }

        if ($end->lessThan($start)) {
            $end = $start->endOfMonth();
        }

        $startDate = $start->toDateString();
        $endDate = $end->toDateString();
        $periodLabel = $start->locale('id')->translatedFormat('F Y');

        if ($start->format('Y-m') !== $end->format('Y-m')) {
            $periodLabel = $start->locale('id')->translatedFormat('j F Y')
                .' – '.$end->locale('id')->translatedFormat('j F Y');
        }

        $periodQuery = fn () => Booking::query()
            ->whereDate('check_in', '>=', $startDate)
            ->whereDate('check_in', '<=', $endDate);

        $bookingSummary = $periodQuery()
            ->toBase()
            ->selectRaw('COUNT(*) as total_bookings')
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as confirmed_bookings', ['confirmed'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as checked_in_bookings', ['checked_in'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as checked_out_bookings', ['checked_out'])
            ->selectRaw('COUNT(CASE WHEN status = ? THEN 1 END) as cancelled_bookings', ['cancelled'])
            ->selectRaw('COUNT(CASE WHEN status <> ? THEN 1 END) as non_cancelled_bookings', ['cancelled'])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?, ?) THEN total ELSE 0 END), 0) as gross_revenue',
                ['confirmed', 'checked_in', 'checked_out'],
            )
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN total ELSE 0 END), 0) as cancelled_value', ['cancelled'])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status IN (?, ?) THEN total ELSE 0 END), 0) as active_booking_value',
                ['confirmed', 'checked_in'],
            )
            ->first();

        $totalBookings = (int) ($bookingSummary->total_bookings ?? 0);
        $nonCancelledBookings = (int) ($bookingSummary->non_cancelled_bookings ?? 0);
        $grossRevenue = (float) ($bookingSummary->gross_revenue ?? 0);
        $activeBookingValue = (float) ($bookingSummary->active_booking_value ?? 0);
        $cancelledValue = (float) ($bookingSummary->cancelled_value ?? 0);
        $averageBookingValue = $nonCancelledBookings > 0
            ? round($grossRevenue / $nonCancelledBookings, 2)
            : 0.0;

        $byRoom = $periodQuery()
            ->with('room:id,name')
            ->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->get(['id', 'room_id', 'total'])
            ->groupBy('room_id')
            ->map(fn ($group): array => [
                'room_name' => $group->first()->room?->name ?? 'Kamar tidak ditemukan',
                'bookings' => $group->count(),
                'revenue' => (float) $group->sum('total'),
            ])
            ->sortByDesc('revenue')
            ->values()
            ->all();

        $bookings = $periodQuery()
            ->with(['guest:id,name', 'room:id,name'])
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (Booking $booking): array => [
                'booking_id' => $booking->getKey(),
                'code' => $booking->code,
                'guest_name' => $booking->guest->name,
                'room_name' => $booking->room->name,
                'check_in' => $booking->check_in,
                'check_out' => $booking->check_out,
                'total' => (float) $booking->total,
                'status' => $booking->status,
            ])
            ->values()
            ->all();

        $formatRupiah = fn (float $amount): string => 'Rp'.number_format($amount, 0, ',', '.');
        $summaryText = $totalBookings > 0
            ? sprintf(
                'Laporan keuangan %s: %d booking (confirmed %d, checked_in %d, checked_out %d, cancelled %d). Pendapatan kotor Rp%s, nilai booking aktif Rp%s, nilai dibatalkan Rp%s. Rata-rata per booking Rp%s. Catatan: data biaya operasional tidak tersedia sehingga laba bersih belum dapat dihitung.',
                $periodLabel,
                $totalBookings,
                (int) $bookingSummary->confirmed_bookings,
                (int) $bookingSummary->checked_in_bookings,
                (int) $bookingSummary->checked_out_bookings,
                (int) $bookingSummary->cancelled_bookings,
                $formatRupiah($grossRevenue),
                $formatRupiah($activeBookingValue),
                $formatRupiah($cancelledValue),
                $formatRupiah($averageBookingValue),
            )
            : sprintf(
                'Laporan keuangan %s: belum ada booking dengan tanggal check-in pada periode ini. Pendapatan kotor Rp0. Catatan: data biaya operasional tidak tersedia sehingga laba bersih belum dapat dihitung.',
                $periodLabel,
            );

        $note = 'Pendapatan kotor dihitung dari total booking berstatus confirmed, checked_in, dan checked_out dengan tanggal check-in di dalam periode. Data biaya operasional tidak tersedia sehingga laba bersih belum dapat dihitung.';
        $result = [
            'period' => [
                'label' => $periodLabel,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => [
                'total_bookings' => $totalBookings,
                'confirmed_bookings' => (int) $bookingSummary->confirmed_bookings,
                'checked_in_bookings' => (int) $bookingSummary->checked_in_bookings,
                'checked_out_bookings' => (int) $bookingSummary->checked_out_bookings,
                'cancelled_bookings' => (int) $bookingSummary->cancelled_bookings,
                'non_cancelled_bookings' => $nonCancelledBookings,
                'gross_revenue' => $grossRevenue,
                'active_booking_value' => $activeBookingValue,
                'cancelled_value' => $cancelledValue,
                'average_booking_value' => $averageBookingValue,
            ],
            'by_room' => $byRoom,
            'bookings' => $bookings,
            'note' => $note,
        ];

        return [
            'Membaca laporan keuangan',
            $result,
            $summaryText,
            'completed',
            $result,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runRoomAvailabilityTool(array $arguments): array
    {
        $defaultCheckIn = now()->timezone('Asia/Jakarta')->addDays(2)->toDateString();
        $checkIn = $this->normalizeDate($arguments['check_in'] ?? null, $defaultCheckIn);
        $defaultCheckOut = CarbonImmutable::parse($checkIn)->addDay()->toDateString();
        $checkOut = $this->normalizeDate($arguments['check_out'] ?? null, $defaultCheckOut);

        if ($checkOut <= $checkIn) {
            $checkOut = CarbonImmutable::parse($checkIn)->addDay()->toDateString();
        }

        $excludeBookingId = isset($arguments['exclude_booking_id']) && is_numeric($arguments['exclude_booking_id'])
            ? (int) $arguments['exclude_booking_id']
            : null;
        $nights = max(1, (int) CarbonImmutable::parse($checkIn)->diffInDays(CarbonImmutable::parse($checkOut)));

        $occupiedRoomIds = Booking::query()
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->whereDate('check_in', '<', $checkOut)
            ->whereDate('check_out', '>', $checkIn)
            ->when($excludeBookingId !== null, fn ($query) => $query->whereKeyNot($excludeBookingId))
            ->pluck('room_id')
            ->unique()
            ->all();

        $availableRooms = Room::query()
            ->where('is_active', true)
            ->when($occupiedRoomIds !== [], fn ($query) => $query->whereNotIn('id', $occupiedRoomIds))
            ->orderBy('price')
            ->get()
            ->map(fn (Room $room): array => [
                'room_id' => $room->getKey(),
                'name' => $room->name,
                'capacity' => (int) $room->capacity,
                'price_per_night' => (float) $room->price,
                'total_for_stay' => (float) $room->price * $nights,
            ])
            ->values()
            ->all();

        $availableCount = count($availableRooms);
        $summary = $availableCount > 0
            ? sprintf(
                '%d kamar tersedia untuk %s s.d. %s (%d malam): %s.',
                $availableCount,
                $checkIn,
                $checkOut,
                $nights,
                implode(', ', array_map(fn (array $r): string => $r['name'], $availableRooms)),
            )
            : sprintf('Tidak ada kamar kosong untuk rentang %s s.d. %s.', $checkIn, $checkOut);

        return [
            'Mengecek ketersediaan kamar',
            [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'available_count' => $availableCount,
                'occupied_count' => count($occupiedRoomIds),
                'available_rooms' => $availableRooms,
            ],
            $summary,
            $availableCount > 0 ? 'completed' : 'warning',
            [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'available_rooms' => array_map(fn (array $r): string => $r['name'], $availableRooms),
                'rooms' => array_map(fn (array $r): array => [
                    'name' => $r['name'],
                    'capacity' => $r['capacity'],
                    'price_per_night' => $r['price_per_night'],
                    'total_for_stay' => $r['total_for_stay'],
                ], $availableRooms),
                'occupied_count' => count($occupiedRoomIds),
            ],
        ];
    }

    /**
     * @return array{0: string, 1: array<string, mixed>, 2: string, 3: string, 4: array<string, mixed>}
     */
    private function runPolicyTool(): array
    {
        $settings = $this->propertySettings();

        $policy = [
            'property_name' => $settings->property_name,
            'property_province' => $settings->property_province,
            'disaster_mode_active' => (bool) $settings->disaster_mode_active,
            'property_access_reopened' => (bool) $settings->property_access_reopened,
            'user_cancellation_refund_percent' => (int) $settings->user_cancellation_refund_percent,
            'disaster_refund_percent' => (int) $settings->disaster_refund_percent,
            'max_reschedule_shift_days' => (int) $settings->max_reschedule_shift_days,
            'public_action_link_hours' => (int) $settings->public_action_link_hours,
        ];

        $summary = sprintf(
            'Refund pribadi %d%%, refund bencana %d%%, batas reschedule normal %d hari. Mode bencana: %s.',
            $policy['user_cancellation_refund_percent'],
            $policy['disaster_refund_percent'],
            $policy['max_reschedule_shift_days'],
            $policy['disaster_mode_active'] ? 'aktif (dikonfirmasi operator)' : 'nonaktif',
        );

        return [
            'Memeriksa kebijakan penginapan',
            $policy,
            $summary,
            'completed',
            $policy,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     * @return array{summary: string, proposals: array<int, array<string, mixed>>}
     *
     * @throws JsonException
     */
    private function parsePlanWithRecovery(
        string $content,
        array $messages,
        string $baseUrl,
        string $apiKey,
        string $model,
    ): array {
        $trimmed = trim($content);

        if ($trimmed !== '') {
            try {
                return $this->parsePlanJson($trimmed);
            } catch (JsonException|UnexpectedValueException) {
                // Model answered in plain text or malformed JSON; ask it to convert the answer below.
            }
        }

        $repairMessages = $messages;

        if ($trimmed !== '') {
            $repairMessages[] = [
                'role' => 'assistant',
                'content' => $trimmed,
            ];
        }

        $repairMessages[] = [
            'role' => 'user',
            'content' => 'Ubah jawaban Anda sebelumnya menjadi satu objek JSON valid dengan kunci "summary" (string) dan "proposals" (array, boleh kosong). Jangan menambah teks di luar JSON.',
        ];

        $repairPayload = [
            'model' => $model,
            'messages' => $repairMessages,
            'response_format' => ['type' => 'json_object'],
            'temperature' => 0.1,
            'max_completion_tokens' => 2000,
        ];

        if (str_starts_with($model, 'openai/gpt-oss')) {
            $repairPayload['reasoning_effort'] = 'low';
        }

        $response = $this->callGroq($baseUrl, $apiKey, $repairPayload);
        $repaired = trim((string) ($response->json('choices.0.message.content') ?? ''));

        if ($repaired !== '') {
            try {
                return $this->parsePlanJson($repaired);
            } catch (JsonException|UnexpectedValueException) {
                // Fall through to a plain-text summary so the operator still receives a response.
            }
        }

        if ($trimmed !== '') {
            return [
                'summary' => Str::limit($trimmed, 1500, ''),
                'proposals' => [],
            ];
        }

        throw new UnexpectedValueException('Groq response did not include a usable summary.');
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeToolArguments(mixed $rawArgs): array
    {
        if (is_array($rawArgs)) {
            return $rawArgs;
        }

        if (! is_string($rawArgs)) {
            return [];
        }

        $trimmed = trim($rawArgs);

        if ($trimmed === '') {
            return [];
        }

        $decoded = json_decode($trimmed, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($trimmed, '{');
        $end = strrpos($trimmed, '}');

        if ($start !== false && $end !== false && $end > $start) {
            $decoded = json_decode(substr($trimmed, $start, $end - $start + 1), true);

            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * @return array{summary: string, proposals: array<int, array<string, mixed>>}
     *
     * @throws JsonException
     */
    private function parsePlanJson(string $content): array
    {
        $trimmed = trim($content);

        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $trimmed, $matches) === 1) {
            $trimmed = $matches[1];
        } elseif (! str_starts_with($trimmed, '{')) {
            $start = strpos($trimmed, '{');
            $end = strrpos($trimmed, '}');

            if ($start !== false && $end !== false && $end > $start) {
                $trimmed = substr($trimmed, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($trimmed, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            throw new UnexpectedValueException('Groq proposal JSON must be an object.');
        }

        $summary = $decoded['summary'] ?? $decoded['message'] ?? $decoded['answer'] ?? null;

        if (! is_string($summary) || trim($summary) === '') {
            throw new UnexpectedValueException('Groq proposal JSON must include a string summary.');
        }

        $proposals = $decoded['proposals'] ?? [];

        if ($proposals === null) {
            $proposals = [];
        }

        if (! is_array($proposals)) {
            throw new UnexpectedValueException('Groq proposal JSON proposals must be an array.');
        }

        return [
            'summary' => trim($summary),
            'proposals' => array_values($proposals),
        ];
    }

    /**
     * @param  array<int, mixed>  $rawProposals
     * @param  array<int, array<string, mixed>>  $steps
     * @return array<int, array<string, mixed>>
     */
    private function validateAndEnrichProposals(array $rawProposals, array $steps): array
    {
        $allowedActions = ['send_action_link', 'recommend_reschedule', 'confirm_disaster_mode', 'monitor'];
        $allowedPriorities = ['high', 'medium', 'low'];
        $settings = $this->propertySettings();
        $hasActiveAlerts = ($settings->active_bmkg_alerts ?? []) !== [];
        $disasterModeActive = (bool) $settings->disaster_mode_active;

        $proposals = [];

        foreach ($rawProposals as $item) {
            if (! is_array($item)) {
                continue;
            }

            $actionType = (string) ($item['action_type'] ?? 'monitor');

            if (! in_array($actionType, $allowedActions, true)) {
                $actionType = 'monitor';
            }

            $priority = (string) ($item['priority'] ?? 'medium');

            if (! in_array($priority, $allowedPriorities, true)) {
                $priority = 'medium';
            }

            $reason = trim((string) ($item['reason'] ?? ''));

            if ($reason === '') {
                continue;
            }

            if ($actionType === 'confirm_disaster_mode') {
                if (! $hasActiveAlerts || $disasterModeActive) {
                    continue;
                }

                $proposals[] = [
                    'id' => 'prop-'.(count($proposals) + 1),
                    'booking_id' => null,
                    'booking_code' => null,
                    'guest_name' => null,
                    'room_name' => null,
                    'check_in' => null,
                    'check_out' => null,
                    'action_type' => 'confirm_disaster_mode',
                    'priority' => $priority,
                    'reason' => $reason,
                    'suggested_check_in' => null,
                    'suggested_check_out' => null,
                    'suggested_room_id' => null,
                    'suggested_room_name' => null,
                    'whatsapp_message' => null,
                ];

                continue;
            }

            $bookingId = $item['booking_id'] ?? null;

            if (! is_numeric($bookingId)) {
                continue;
            }

            $booking = Booking::query()
                ->with(['guest:id,name,phone', 'room:id,name'])
                ->find((int) $bookingId);

            if ($booking === null) {
                continue;
            }

            $suggestedRoom = null;

            if (isset($item['suggested_room_id']) && is_numeric($item['suggested_room_id'])) {
                $suggestedRoom = Room::query()
                    ->where('is_active', true)
                    ->find((int) $item['suggested_room_id']);
            }

            $suggestedCheckIn = $this->optionalDate($item['suggested_check_in'] ?? null);
            $suggestedCheckOut = $this->optionalDate($item['suggested_check_out'] ?? null);

            $proposals[] = [
                'id' => 'prop-'.(count($proposals) + 1),
                'booking_id' => $booking->getKey(),
                'booking_code' => $booking->code,
                'guest_name' => $booking->guest->name,
                'guest_phone' => $booking->guest->phone,
                'room_name' => $booking->room->name,
                'check_in' => $booking->check_in,
                'check_out' => $booking->check_out,
                'action_type' => $actionType,
                'priority' => $priority,
                'reason' => $reason,
                'suggested_check_in' => $suggestedCheckIn,
                'suggested_check_out' => $suggestedCheckOut,
                'suggested_room_id' => $suggestedRoom?->getKey(),
                'suggested_room_name' => $suggestedRoom?->name,
                'whatsapp_message' => $this->sanitizeWhatsAppMessage((string) ($item['whatsapp_message'] ?? '')) ?: null,
            ];
        }

        // Guarantee operator sees disaster-mode confirmation reminder when BMKG has active alerts
        // and disaster mode has not been confirmed yet.
        $alreadyHasDisasterProposal = array_filter(
            $proposals,
            fn (array $p): bool => $p['action_type'] === 'confirm_disaster_mode',
        ) !== [];

        if ($hasActiveAlerts && ! $disasterModeActive && ! $alreadyHasDisasterProposal) {
            array_unshift($proposals, [
                'id' => 'prop-disaster-confirm',
                'booking_id' => null,
                'booking_code' => null,
                'guest_name' => null,
                'room_name' => null,
                'check_in' => null,
                'check_out' => null,
                'action_type' => 'confirm_disaster_mode',
                'priority' => 'high',
                'reason' => 'Ada peringatan BMKG aktif di provinsi, namun mode bencana belum dikonfirmasi operator. Periksa apakah akses ke penginapan terdampak sebelum mengaktifkan refund bencana dan perpanjangan reschedule.',
                'suggested_check_in' => null,
                'suggested_check_out' => null,
                'suggested_room_id' => null,
                'suggested_room_name' => null,
                'whatsapp_message' => null,
            ]);
        }

        $heavyRainRisk = $this->heavyRainRisk($settings);

        if ($heavyRainRisk['detected']) {
            $proposals = $this->appendHeavyRainReminders($proposals, $heavyRainRisk);
        }

        return $proposals;
    }

    /**
     * @return array{detected: bool, province: string, dates: array<int, string>, alerts: array<int, string>}
     */
    private function heavyRainRisk(PropertySetting $settings): array
    {
        $alerts = array_values(array_filter(
            $settings->active_bmkg_alerts ?? [],
            fn (mixed $alert): bool => is_array($alert) && $this->isHeavyRainAlert($alert),
        ));

        if ($alerts === []) {
            return [
                'detected' => false,
                'province' => $settings->property_province,
                'dates' => [],
                'alerts' => [],
            ];
        }

        $today = now()->timezone('Asia/Jakarta');

        return [
            'detected' => true,
            'province' => $settings->property_province,
            'dates' => [$today->toDateString(), $today->copy()->addDay()->toDateString()],
            'alerts' => array_values(array_map(
                fn (array $alert): string => (string) ($alert['title'] ?? ''),
                $alerts,
            )),
        ];
    }

    /**
     * @param  array<string, mixed>  $alert
     */
    private function isHeavyRainAlert(array $alert): bool
    {
        $text = Str::lower(((string) ($alert['title'] ?? '')).' '.((string) ($alert['description'] ?? '')));

        return Str::contains($text, self::HEAVY_RAIN_KEYWORDS);
    }

    /**
     * @param  array<int, array<string, mixed>>  $proposals
     * @param  array{detected: bool, province: string, dates: array<int, string>, alerts: array<int, string>}  $heavyRainRisk
     * @return array<int, array<string, mixed>>
     */
    private function appendHeavyRainReminders(array $proposals, array $heavyRainRisk): array
    {
        $affectedBookings = Booking::query()
            ->with(['guest:id,name,phone', 'room:id,name'])
            ->where('status', 'confirmed')
            ->whereNull('public_action_used_at')
            ->where(function ($query) use ($heavyRainRisk): void {
                foreach ($heavyRainRisk['dates'] as $date) {
                    $query->orWhereDate('check_in', $date);
                }
            })
            ->whereDoesntHave('changeRequests', fn ($query) => $query->where('status', 'pending'))
            ->orderBy('check_in')
            ->orderBy('id')
            ->get();

        foreach ($affectedBookings as $booking) {
            $eventDate = CarbonImmutable::parse((string) $booking->check_in);
            $suggestedCheckIn = $eventDate->addDay()->toDateString();
            $suggestedCheckOut = CarbonImmutable::parse((string) $booking->check_out)->addDay()->toDateString();
            $eventDateLabel = $this->formatIndonesianDate($eventDate->toDateString());
            $suggestedDateLabel = $this->formatIndonesianDate($suggestedCheckIn);
            $fallbackMessage = sprintf(
                'Halo %s, kami menginformasikan bahwa cuaca di %s akan hujan lebat pada %s. Untuk kenyamanan Anda, kami sarankan menggeser check-in Anda ke %s. Terima kasih.',
                $booking->guest->name,
                $heavyRainRisk['province'],
                $eventDateLabel,
                $suggestedDateLabel,
            );
            $heavyRainReason = sprintf(
                'BMKG memperingatkan hujan lebat berpotensi bencana alam di %s pada %s. Tamu check-in pada tanggal tersebut disarankan menggeser check-in ke %s.',
                $heavyRainRisk['province'],
                $eventDateLabel,
                $suggestedDateLabel,
            );

            $existingIndex = null;

            foreach ($proposals as $index => $proposal) {
                if ((int) ($proposal['booking_id'] ?? 0) === (int) $booking->getKey()
                    && ($proposal['action_type'] ?? '') !== 'confirm_disaster_mode') {
                    $existingIndex = $index;
                    break;
                }
            }

            if ($existingIndex !== null) {
                $proposal = $proposals[$existingIndex];

                if (($proposal['action_type'] ?? '') === 'monitor') {
                    $proposal['action_type'] = 'recommend_reschedule';
                    $proposal['priority'] = 'high';
                    $proposal['reason'] = $heavyRainReason;
                }

                $proposal['suggested_check_in'] = $suggestedCheckIn;
                $proposal['suggested_check_out'] = $suggestedCheckOut;

                if (trim((string) ($proposal['whatsapp_message'] ?? '')) === '') {
                    $proposal['whatsapp_message'] = $fallbackMessage;
                }

                $proposals[$existingIndex] = $proposal;

                continue;
            }

            $proposals[] = [
                'id' => 'prop-'.(count($proposals) + 1),
                'booking_id' => $booking->getKey(),
                'booking_code' => $booking->code,
                'guest_name' => $booking->guest->name,
                'guest_phone' => $booking->guest->phone,
                'room_name' => $booking->room->name,
                'check_in' => $booking->check_in,
                'check_out' => $booking->check_out,
                'action_type' => 'recommend_reschedule',
                'priority' => 'high',
                'reason' => $heavyRainReason,
                'suggested_check_in' => $suggestedCheckIn,
                'suggested_check_out' => $suggestedCheckOut,
                'suggested_room_id' => null,
                'suggested_room_name' => null,
                'whatsapp_message' => $fallbackMessage,
            ];
        }

        return $proposals;
    }

    private function sanitizeWhatsAppMessage(string $message): string
    {
        $message = trim($message);
        $withoutPlaceholders = preg_replace(
            '/\s*[\[\(\{]\s*(?:link|tautan|url|link\s+konfirmasi|tautan\s+konfirmasi|link\s+tamu|tautan\s+tamu)\s*[\]\)\}]\s*/iu',
            ' ',
            $message,
        );

        if ($withoutPlaceholders === null || $withoutPlaceholders === $message) {
            return $message;
        }

        $cleaned = preg_replace('/\s+([.,!?])/u', '$1', $withoutPlaceholders) ?? $withoutPlaceholders;
        $cleaned = preg_replace('/[:;]\s*([.,!?])/u', '$1', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/[ \t]{2,}/u', ' ', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/[ \t]+\n/u', "\n", $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\n{3,}/u', "\n\n", $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/\s*[:;]\s*$/u', '', $cleaned) ?? $cleaned;

        return trim($cleaned);
    }

    private function formatIndonesianDate(string $date): string
    {
        return CarbonImmutable::parse($date)->locale('id')->translatedFormat('j F');
    }

    private function propertySettings(): PropertySetting
    {
        return PropertySetting::current();
    }

    private function normalizeDate(mixed $value, string $fallback): string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) !== 1) {
            return $fallback;
        }

        return trim($value);
    }

    private function optionalDate(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($value)) !== 1) {
            return null;
        }

        return trim($value);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function callGroq(string $baseUrl, string $apiKey, array $payload): Response
    {
        $maxAttempts = app()->runningUnitTests() ? 1 : 3;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(30)
                ->post($baseUrl.'/chat/completions', $payload);

            if ($response->status() === 429 && $attempt < $maxAttempts) {
                $retryAfter = (int) ceil((float) ($response->header('Retry-After') ?: 5));
                $sleepSeconds = max(1, min($retryAfter, 10));
                sleep($sleepSeconds);

                continue;
            }

            return $response->throw();
        }

        throw new UnexpectedValueException('Groq request exhausted retry attempts.');
    }
}
