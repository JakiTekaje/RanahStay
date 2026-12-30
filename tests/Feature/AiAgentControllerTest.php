<?php

namespace Tests\Feature;

use App\Models\AiAgentRun;
use App\Models\Booking;
use App\Models\Guest;
use App\Models\PropertySetting;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAgentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_agent_returns_503_when_groq_api_key_is_missing(): void
    {
        config(['services.groq.api_key' => '']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tangani tamu yang terdampak cuaca besok',
            ])
            ->assertStatus(503)
            ->assertJsonFragment([
                'message' => 'Agen belum tersedia. Pastikan GROQ_API_KEY dikonfigurasi pada server.',
            ]);
    }

    public function test_agent_runs_tools_records_steps_and_waits_for_operator_approval(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);

        $tomorrow = now()->timezone('Asia/Jakarta')->addDay()->toDateString();
        $checkOut = now()->timezone('Asia/Jakarta')->addDays(3)->toDateString();

        $room1 = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $room2 = Room::query()->create([
            'name' => 'Kamar Deluxe',
            'capacity' => 3,
            'price' => 550000,
            'is_active' => true,
        ]);
        $guest = Guest::query()->create([
            'name' => 'Raka Pratama',
            'phone' => '081234567890',
        ]);
        $booking = Booking::query()->create([
            'code' => 'RS-TEST-WEATHER',
            'token' => 'weather-agent-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room1->id,
            'check_in' => $tomorrow,
            'check_out' => $checkOut,
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Cache::forget('weather.open-meteo.padang');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                '<rss version="2.0"><channel><item><title>Hujan Lebat di Sumatera Barat</title>'
                .'<description>Waspada hujan lebat.</description>'
                .'<pubDate>Tue, 29 Dec 2026 10:00:00 +0000</pubDate></item></channel></rss>',
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 86,
                    'weather_code' => 95,
                    'wind_speed_10m' => 14.2,
                ],
                'daily' => [
                    'time' => [now()->timezone('Asia/Jakarta')->toDateString(), $tomorrow],
                    'weather_code' => [61, 95],
                    'temperature_2m_min' => [24.0, 23.5],
                    'temperature_2m_max' => [30.0, 29.0],
                    'precipitation_probability_max' => [70, 90],
                ],
            ], 200),
            'api.groq.com/openai/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => null,
                            'tool_calls' => [
                                [
                                    'id' => 'call_weather',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'check_weather_and_alerts',
                                        'arguments' => '{}',
                                    ],
                                ],
                                [
                                    'id' => 'call_bookings',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'find_affected_bookings',
                                        'arguments' => json_encode([
                                            'start_date' => $tomorrow,
                                            'end_date' => $tomorrow,
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_rooms',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'check_room_availability',
                                        'arguments' => json_encode([
                                            'check_in' => $checkOut,
                                            'check_out' => now()->timezone('Asia/Jakarta')->addDays(5)->toDateString(),
                                            'exclude_booking_id' => $booking->id,
                                        ]),
                                    ],
                                ],
                                [
                                    'id' => 'call_policy',
                                    'type' => 'function',
                                    'function' => [
                                        'name' => 'get_property_policy',
                                        'arguments' => '{}',
                                    ],
                                ],
                            ],
                        ],
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => json_encode([
                                'summary' => 'Terdapat 1 peringatan BMKG aktif dan 1 tamu check-in besok. Mode bencana belum dikonfirmasi.',
                                'proposals' => [[
                                    'booking_id' => $booking->id,
                                    'action_type' => 'recommend_reschedule',
                                    'priority' => 'high',
                                    'reason' => 'Tamu check-in saat prakiraan hujan petir dan tersedia Kamar Deluxe untuk alternatif.',
                                    'suggested_check_in' => $checkOut,
                                    'suggested_check_out' => now()->timezone('Asia/Jakarta')->addDays(5)->toDateString(),
                                    'suggested_room_id' => $room2->id,
                                    'whatsapp_message' => 'Halo Raka Pratama, kami memantau potensi cuaca buruk besok untuk booking RS-TEST-WEATHER.',
                                ]],
                            ]),
                        ],
                    ]],
                ]),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tangani tamu yang terdampak cuaca besok',
            ])
            ->assertCreated();

        $runId = $response->json('id');
        $this->assertSame('pending_approval', $response->json('status'));
        $this->assertCount(5, $response->json('steps'));
        $this->assertSame('check_weather_and_alerts', $response->json('steps.0.tool'));
        $this->assertSame('find_affected_bookings', $response->json('steps.1.tool'));
        $this->assertSame('check_room_availability', $response->json('steps.2.tool'));
        $this->assertSame('get_property_policy', $response->json('steps.3.tool'));
        $this->assertSame('compose_proposal', $response->json('steps.4.tool'));

        // Guarantees disaster mode is NOT auto-enabled and confirmation proposal is included
        $this->assertDatabaseHas('property_settings', [
            'identifier' => 'property',
            'disaster_mode_active' => 0,
        ]);
        $proposals = $response->json('proposals');
        $this->assertCount(2, $proposals);
        $this->assertSame('confirm_disaster_mode', $proposals[0]['action_type']);
        $this->assertSame('recommend_reschedule', $proposals[1]['action_type']);
        $this->assertSame('Kamar Deluxe', $proposals[1]['suggested_room_name']);

        // Now approve both proposals
        $approveResponse = $this->actingAs($user)
            ->postJson(route('ai-agent.runs.approve', ['run' => $runId]), [
                'proposal_ids' => array_column($proposals, 'id'),
            ])
            ->assertOk();

        $this->assertSame('approved', $approveResponse->json('run.status'));
        $this->assertCount(1, $approveResponse->json('contacts'));
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $approveResponse->json('contacts.0.whatsapp_url'));
        $this->assertNotNull($approveResponse->json('contacts.0.action_url'));

        // Disaster mode is now confirmed by operator
        $setting = PropertySetting::query()->where('identifier', 'property')->firstOrFail();
        $this->assertTrue($setting->disaster_mode_active);
        $this->assertSame($user->id, $setting->disaster_mode_confirmed_by);

        // Second approval attempt is rejected
        $this->actingAs($user)
            ->postJson(route('ai-agent.runs.approve', ['run' => $runId]))
            ->assertUnprocessable();
    }

    public function test_agent_run_can_be_rejected_and_is_isolated_per_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $run = AiAgentRun::query()->create([
            'user_id' => $owner->id,
            'command' => 'cek tamu besok',
            'status' => 'pending_approval',
            'summary' => 'Ringkasan uji.',
            'steps' => [],
            'proposals' => [],
            'execution_results' => [],
        ]);

        $this->actingAs($otherUser)
            ->postJson(route('ai-agent.runs.reject', ['run' => $run->id]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->postJson(route('ai-agent.runs.reject', ['run' => $run->id]))
            ->assertOk()
            ->assertJsonPath('run.status', 'rejected');

        $this->assertDatabaseHas('ai_agent_runs', [
            'id' => $run->id,
            'status' => 'rejected',
        ]);
    }

    public function test_heavy_rain_alert_adds_shifted_reminder_proposals_for_guests_checking_in_on_event_dates(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $raka = Guest::query()->create(['name' => 'Raka Pratama', 'phone' => '081234567890']);
        $siti = Guest::query()->create(['name' => 'Siti Rahma', 'phone' => '081234567891']);
        $bima = Guest::query()->create(['name' => 'Bima Santoso', 'phone' => '081234567892']);

        Booking::query()->create([
            'code' => 'RS-HEAVY-RAKA',
            'token' => 'heavy-rain-token-raka',
            'guest_id' => $raka->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-30',
            'check_out' => '2027-01-01',
            'total' => 700000,
            'status' => 'confirmed',
        ]);
        Booking::query()->create([
            'code' => 'RS-HEAVY-SITI',
            'token' => 'heavy-rain-token-siti',
            'guest_id' => $siti->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-31',
            'check_out' => '2027-01-02',
            'total' => 700000,
            'status' => 'confirmed',
        ]);
        Booking::query()->create([
            'code' => 'RS-HEAVY-BIMA',
            'token' => 'heavy-rain-token-bima',
            'guest_id' => $bima->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-02',
            'check_out' => '2027-01-04',
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        $this->fakeAgentDependencies(
            '<rss version="2.0"><channel><item><title>Hujan Lebat di Sumatera Barat</title>'
            .'<description>Waspada hujan lebat berpotensi banjir dan longsor.</description>'
            .'<pubDate>Wed, 30 Dec 2026 02:00:00 +0000</pubDate></item></channel></rss>',
            [
                $this->groqToolCallsResponse([$this->weatherToolCall()]),
                $this->groqFinalResponse([], 'BMKG memperingatkan hujan lebat berpotensi bencana alam di Sumatera Barat.'),
            ],
        );

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tangani tamu terdampak hujan lebat',
            ])
            ->assertCreated();

        $proposals = collect($response->json('proposals'));
        $rakaProposal = $proposals->firstWhere('booking_code', 'RS-HEAVY-RAKA');

        $this->assertNotNull($rakaProposal);
        $this->assertSame('recommend_reschedule', $rakaProposal['action_type']);
        $this->assertSame('high', $rakaProposal['priority']);
        $this->assertSame('2026-12-31', $rakaProposal['suggested_check_in']);
        $this->assertSame('2027-01-02', $rakaProposal['suggested_check_out']);
        $this->assertSame(
            'Halo Raka Pratama, kami menginformasikan bahwa cuaca di Sumatera Barat akan hujan lebat pada 30 Desember. Untuk kenyamanan Anda, kami sarankan menggeser check-in Anda ke 31 Desember. Terima kasih.',
            $rakaProposal['whatsapp_message'],
        );

        $sitiProposal = $proposals->firstWhere('booking_code', 'RS-HEAVY-SITI');
        $this->assertNotNull($sitiProposal);
        $this->assertSame('2027-01-01', $sitiProposal['suggested_check_in']);
        $this->assertStringContainsString('hujan lebat pada 31 Desember', $sitiProposal['whatsapp_message']);
        $this->assertStringContainsString('check-in Anda ke 1 Januari', $sitiProposal['whatsapp_message']);
        $this->assertNull($proposals->firstWhere('booking_code', 'RS-HEAVY-BIMA'));

        $approveResponse = $this->actingAs($user)
            ->postJson(route('ai-agent.runs.approve', ['run' => $response->json('id')]), [
                'proposal_ids' => [$rakaProposal['id']],
            ])
            ->assertOk();

        $this->assertCount(1, $approveResponse->json('contacts'));
        $contact = $approveResponse->json('contacts.0');
        $this->assertSame('RS-HEAVY-RAKA', $contact['booking_code']);
        $this->assertNotNull($contact['action_url']);
        $this->assertStringContainsString('akan hujan lebat pada 30 Desember', $contact['message']);
        $this->assertStringEndsWith($contact['action_url'], $contact['message']);
        $this->assertStringNotContainsString('[link]', $contact['message']);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $contact['whatsapp_url']);

        parse_str((string) parse_url($contact['whatsapp_url'], PHP_URL_QUERY), $query);
        $this->assertSame($contact['message'], $query['text']);
    }

    public function test_approved_message_removes_ai_link_placeholder_and_appends_real_action_link(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $guest = Guest::query()->create(['name' => 'Raka Pratama', 'phone' => '081234567890']);
        $booking = Booking::query()->create([
            'code' => 'RS-PLACEHOLDER',
            'token' => 'placeholder-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-30',
            'check_out' => '2027-01-01',
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        $this->fakeAgentDependencies(
            '<rss version="2.0"><channel><item><title>Hujan Lebat di Sumatera Barat</title>'
            .'<description>Waspada hujan lebat berpotensi banjir dan longsor.</description>'
            .'<pubDate>Wed, 30 Dec 2026 02:00:00 +0000</pubDate></item></channel></rss>',
            [
                $this->groqToolCallsResponse([$this->weatherToolCall()]),
                $this->groqFinalResponse([[
                    'booking_id' => $booking->id,
                    'action_type' => 'recommend_reschedule',
                    'priority' => 'high',
                    'reason' => 'Hujan lebat berpotensi bencana alam di Sumatera Barat.',
                    'suggested_check_in' => '2027-01-05',
                    'suggested_check_out' => '2027-01-07',
                    'suggested_room_id' => null,
                    'whatsapp_message' => 'Halo Raka Pratama, kami menginformasikan bahwa cuaca di Sumatera Barat akan hujan lebat pada 30 Desember. Untuk kenyamanan Anda, kami sarankan menggeser check-in Anda ke 31 Desember. Silakan konfirmasi melalui link berikut: [link]. Terima kasih.',
                ]]),
            ],
        );

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tangani tamu terdampak hujan lebat',
            ])
            ->assertCreated();

        $expectedDraft = 'Halo Raka Pratama, kami menginformasikan bahwa cuaca di Sumatera Barat akan hujan lebat pada 30 Desember. Untuk kenyamanan Anda, kami sarankan menggeser check-in Anda ke 31 Desember. Silakan konfirmasi melalui link berikut. Terima kasih.';
        $proposal = collect($response->json('proposals'))->firstWhere('booking_code', 'RS-PLACEHOLDER');

        $this->assertNotNull($proposal);
        $this->assertSame($expectedDraft, $proposal['whatsapp_message']);
        $this->assertSame('2026-12-31', $proposal['suggested_check_in']);
        $this->assertSame('2027-01-02', $proposal['suggested_check_out']);

        $approveResponse = $this->actingAs($user)
            ->postJson(route('ai-agent.runs.approve', ['run' => $response->json('id')]), [
                'proposal_ids' => [$proposal['id']],
            ])
            ->assertOk();

        $contact = $approveResponse->json('contacts.0');
        $this->assertNotNull($contact['action_url']);
        $this->assertSame(
            $expectedDraft."\n\nJika ingin mengajukan pembatalan atau reschedule, gunakan tautan berikut:\n".$contact['action_url'],
            $contact['message'],
        );
        $this->assertStringNotContainsString('[link]', $contact['message']);
    }

    public function test_non_heavy_rain_alert_does_not_add_reschedule_reminder_proposals(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $guest = Guest::query()->create(['name' => 'Raka Pratama', 'phone' => '081234567890']);
        Booking::query()->create([
            'code' => 'RS-WINDY',
            'token' => 'windy-booking-token',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-30',
            'check_out' => '2027-01-01',
            'total' => 700000,
            'status' => 'confirmed',
        ]);

        $this->fakeAgentDependencies(
            '<rss version="2.0"><channel><item><title>Angin Kencang di Sumatera Barat</title>'
            .'<description>Waspada angin kencang.</description>'
            .'<pubDate>Wed, 30 Dec 2026 02:00:00 +0000</pubDate></item></channel></rss>',
            [
                $this->groqToolCallsResponse([$this->weatherToolCall()]),
                $this->groqFinalResponse([], 'Terdapat peringatan angin kencang di Sumatera Barat.'),
            ],
        );

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tangani tamu terdampak cuaca',
            ])
            ->assertCreated();

        $proposals = collect($response->json('proposals'));
        $this->assertCount(1, $proposals);
        $this->assertSame('confirm_disaster_mode', $proposals->first()['action_type']);
        $this->assertNull($proposals->firstWhere('action_type', 'recommend_reschedule'));
    }

    public function test_conversational_command_outside_examples_is_repaired_into_valid_agent_response(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);

        $plainAnswer = 'Maaf, saya tidak dapat membuat puisi karena agen ini hanya membantu operasional penginapan.';

        $this->fakeAgentDependencies('<rss version="2.0"><channel></channel></rss>', [
            [
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => $plainAnswer,
                    ],
                ]],
            ],
            $this->groqFinalResponse([], $plainAnswer),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tolong buatkan puisi tentang pantai',
            ])
            ->assertCreated();

        $this->assertSame($plainAnswer, $response->json('summary'));
        $this->assertSame([], $response->json('proposals'));
        $this->assertSame('pending_approval', $response->json('status'));
        Http::assertSentCount(2);
    }

    public function test_plain_text_answer_still_returns_summary_when_json_repair_also_fails(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);

        $plainAnswer = 'Saya hanya dapat membantu pertanyaan operasional penginapan RanahStay.';

        $this->fakeAgentDependencies('<rss version="2.0"><channel></channel></rss>', [
            [
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => $plainAnswer,
                    ],
                ]],
            ],
            [
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Tetap bukan JSON.',
                    ],
                ]],
            ],
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'jelaskan cara membuat kue lapis',
            ])
            ->assertCreated();

        $this->assertSame($plainAnswer, $response->json('summary'));
        $this->assertSame([], $response->json('proposals'));
    }

    public function test_malformed_tool_call_arguments_are_sanitized_and_command_still_completes(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);

        $this->fakeAgentDependencies('<rss version="2.0"><channel></channel></rss>', [
            $this->groqToolCallsResponse([[
                'id' => 'call_search',
                'type' => 'function',
                'function' => [
                    'name' => 'search_bookings',
                    'arguments' => '{"keyword": "Raka", ',
                ],
            ]]),
            $this->groqFinalResponse([], 'Ditemukan 0 booking yang cocok dengan pencarian.'),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'cari booking atas nama Raka',
            ])
            ->assertCreated();

        $this->assertSame('search_bookings', $response->json('steps.0.tool'));
        $this->assertSame('completed', $response->json('steps.0.status'));
        $this->assertSame('Ditemukan 0 booking yang cocok dengan pencarian.', $response->json('summary'));

        Http::assertSent(function ($request): bool {
            foreach (($request['messages'] ?? []) as $message) {
                if (($message['role'] ?? null) !== 'assistant' || empty($message['tool_calls'])) {
                    continue;
                }

                foreach ($message['tool_calls'] as $toolCall) {
                    $arguments = $toolCall['function']['arguments'] ?? null;

                    if (! is_string($arguments)) {
                        return false;
                    }

                    json_decode($arguments, true);

                    if (json_last_error() !== JSON_ERROR_NONE) {
                        return false;
                    }
                }
            }

            return true;
        });
    }

    public function test_search_bookings_tool_answers_general_booking_questions(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);

        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $raka = Guest::query()->create(['name' => 'Raka Pratama', 'phone' => '081234567890']);
        $siti = Guest::query()->create(['name' => 'Siti Rahma', 'phone' => '081234567891']);

        Booking::query()->create([
            'code' => 'RS-SEARCH-RAKA',
            'token' => 'search-token-raka',
            'guest_id' => $raka->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'total' => 700000,
            'status' => 'confirmed',
        ]);
        Booking::query()->create([
            'code' => 'RS-SEARCH-SITI',
            'token' => 'search-token-siti',
            'guest_id' => $siti->id,
            'room_id' => $room->id,
            'check_in' => '2027-02-10',
            'check_out' => '2027-02-12',
            'total' => 700000,
            'status' => 'cancelled',
        ]);

        $this->fakeAgentDependencies('<rss version="2.0"><channel></channel></rss>', [
            $this->groqToolCallsResponse([[
                'id' => 'call_search_raka',
                'type' => 'function',
                'function' => [
                    'name' => 'search_bookings',
                    'arguments' => json_encode([
                        'keyword' => 'Raka',
                        'status' => 'confirmed',
                    ]),
                ],
            ]]),
            $this->groqFinalResponse([], 'Ditemukan 1 booking atas nama Raka Pratama dengan kode RS-SEARCH-RAKA.'),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'tampilkan booking aktif atas nama Raka',
            ])
            ->assertCreated();

        $this->assertSame('search_bookings', $response->json('steps.0.tool'));
        $this->assertSame(1, $response->json('steps.0.details.count'));
        $this->assertSame(['RS-SEARCH-RAKA'], $response->json('steps.0.details.codes'));
        $this->assertSame(700000, $response->json('steps.0.details.total_amount'));
        $this->assertSame('Ditemukan 1 booking atas nama Raka Pratama dengan kode RS-SEARCH-RAKA.', $response->json('summary'));
        $this->assertSame([], $response->json('proposals'));
    }

    public function test_financial_report_tool_answers_monthly_profit_question_with_booking_revenue(): void
    {
        $user = User::factory()->create();
        config([
            'services.groq.api_key' => 'test-groq-key',
            'services.groq.model' => 'llama-3.3-70b-versatile',
            'services.groq.base_url' => 'https://api.groq.com/openai/v1',
        ]);
        $this->travelTo(CarbonImmutable::parse('2026-12-30 09:00:00', 'Asia/Jakarta'));

        $room = Room::query()->create([
            'name' => 'Kamar Standar',
            'capacity' => 2,
            'price' => 350000,
            'is_active' => true,
        ]);
        $guest = Guest::query()->create(['name' => 'Raka Pratama', 'phone' => '081234567890']);

        Booking::query()->create([
            'code' => 'RS-FIN-CONFIRMED',
            'token' => 'fin-token-confirmed',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-10',
            'check_out' => '2026-12-12',
            'total' => 700000,
            'status' => 'confirmed',
        ]);
        Booking::query()->create([
            'code' => 'RS-FIN-CHECKEDIN',
            'token' => 'fin-token-checkedin',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-15',
            'check_out' => '2026-12-16',
            'total' => 350000,
            'status' => 'checked_in',
        ]);
        Booking::query()->create([
            'code' => 'RS-FIN-CANCELLED',
            'token' => 'fin-token-cancelled',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2026-12-20',
            'check_out' => '2026-12-21',
            'total' => 900000,
            'status' => 'cancelled',
        ]);
        Booking::query()->create([
            'code' => 'RS-FIN-NEXT-MONTH',
            'token' => 'fin-token-next-month',
            'guest_id' => $guest->id,
            'room_id' => $room->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-11',
            'total' => 500000,
            'status' => 'confirmed',
        ]);

        $this->fakeAgentDependencies('<rss version="2.0"><channel></channel></rss>', [
            $this->groqToolCallsResponse([[
                'id' => 'call_finance',
                'type' => 'function',
                'function' => [
                    'name' => 'get_financial_report',
                    'arguments' => '{}',
                ],
            ]]),
            $this->groqFinalResponse(
                [],
                'Pendapatan kotor Desember 2026 adalah Rp1.050.000 dari 2 booking non-cancelled; laba bersih belum dapat dihitung karena data biaya operasional tidak tersedia.',
            ),
        ]);

        $response = $this->actingAs($user)
            ->postJson(route('ai-agent.commands.store'), [
                'command' => 'berapa keuntungan bulan ini?',
            ])
            ->assertCreated();

        $this->assertSame('get_financial_report', $response->json('steps.0.tool'));
        $this->assertSame('completed', $response->json('steps.0.status'));
        $this->assertSame('Desember 2026', $response->json('steps.0.details.period.label'));
        $this->assertSame('2026-12-01', $response->json('steps.0.details.period.start_date'));
        $this->assertSame('2026-12-31', $response->json('steps.0.details.period.end_date'));
        $this->assertSame(3, $response->json('steps.0.details.summary.total_bookings'));
        $this->assertSame(1, $response->json('steps.0.details.summary.confirmed_bookings'));
        $this->assertSame(1, $response->json('steps.0.details.summary.checked_in_bookings'));
        $this->assertSame(1, $response->json('steps.0.details.summary.cancelled_bookings'));
        $this->assertEquals(1050000, $response->json('steps.0.details.summary.gross_revenue'));
        $this->assertEquals(1050000, $response->json('steps.0.details.summary.active_booking_value'));
        $this->assertEquals(900000, $response->json('steps.0.details.summary.cancelled_value'));
        $this->assertEquals(525000, $response->json('steps.0.details.summary.average_booking_value'));
        $this->assertSame('Kamar Standar', $response->json('steps.0.details.by_room.0.room_name'));
        $this->assertSame(2, $response->json('steps.0.details.by_room.0.bookings'));
        $this->assertStringContainsString('laba bersih belum dapat dihitung', $response->json('steps.0.details.note'));
        $this->assertSame([], $response->json('proposals'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $groqResponses
     */
    private function fakeAgentDependencies(string $rssXml, array $groqResponses): void
    {
        $today = now()->timezone('Asia/Jakarta')->toDateString();
        $tomorrow = now()->timezone('Asia/Jakarta')->addDay()->toDateString();
        $groqSequence = Http::sequence();

        foreach ($groqResponses as $response) {
            $groqSequence->push($response);
        }

        Cache::forget('bmkg.weather-alerts.sumatera-barat');
        Cache::forget('weather.open-meteo.padang');
        Http::preventStrayRequests();
        Http::fake([
            'www.bmkg.go.id/alerts/nowcast/id/rss.xml' => Http::response(
                $rssXml,
                200,
                ['Content-Type' => 'application/rss+xml'],
            ),
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 27.5,
                    'relative_humidity_2m' => 86,
                    'weather_code' => 95,
                    'wind_speed_10m' => 14.2,
                ],
                'daily' => [
                    'time' => [$today, $tomorrow],
                    'weather_code' => [61, 95],
                    'temperature_2m_min' => [24.0, 23.5],
                    'temperature_2m_max' => [30.0, 29.0],
                    'precipitation_probability_max' => [70, 90],
                ],
            ], 200),
            'api.groq.com/openai/v1/chat/completions' => $groqSequence,
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $toolCalls
     * @return array<string, mixed>
     */
    private function groqToolCallsResponse(array $toolCalls): array
    {
        return [
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => $toolCalls,
                ],
            ]],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $proposals
     * @return array<string, mixed>
     */
    private function groqFinalResponse(array $proposals, string $summary = 'Ringkasan uji.'): array
    {
        return [
            'choices' => [[
                'message' => [
                    'role' => 'assistant',
                    'content' => json_encode([
                        'summary' => $summary,
                        'proposals' => $proposals,
                    ]),
                ],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function weatherToolCall(): array
    {
        return [
            'id' => 'call_weather',
            'type' => 'function',
            'function' => [
                'name' => 'check_weather_and_alerts',
                'arguments' => '{}',
            ],
        ];
    }
}
