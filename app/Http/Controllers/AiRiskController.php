<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AiAgentPlanner;
use App\Services\BmkgWeatherAlertMonitor;
use App\Services\LiveRiskDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AiRiskController extends Controller
{
    public function publicCenter(LiveRiskDataService $riskData): View
    {
        return view('welcome', [
            'page' => 'ai-risk-center',
            'riskData' => $riskData->snapshot(),
        ]);
    }

    public function riskMap(LiveRiskDataService $riskData): View
    {
        return view('welcome', [
            'page' => 'risk-map',
            'riskMapData' => $riskData->mapSnapshot(),
        ]);
    }

    public function index(
        Request $request,
        BmkgWeatherAlertMonitor $monitor,
        AiAgentPlanner $planner,
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $bmkgStatus = $monitor->refresh();
        $recentRuns = $planner->recentForUser($user->getKey());
        $agentConfigured = trim((string) config('services.groq.api_key')) !== '';

        return view('ai-risk.index', compact('bmkgStatus', 'recentRuns', 'agentConfigured'));
    }
}
