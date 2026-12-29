<?php

namespace App\Http\Controllers;

use App\Services\BmkgWeatherAlertMonitor;
use Illuminate\Contracts\View\View;

class AiRiskController extends Controller
{
    public function index(BmkgWeatherAlertMonitor $monitor): View
    {
        $bmkgStatus = $monitor->refresh();

        return view('ai-risk.index', compact('bmkgStatus'));
    }
}
