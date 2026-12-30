<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>RanahStay Dashboard</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div id="app" data-page="dashboard" data-authenticated="true"></div>
    <script id="navigation-routes" type="application/json">{!! Illuminate\Support\Js::encode([
        'dashboard' => route('dashboard', [], false),
        'bookings' => route('bookings.index', [], false),
        'aiAgent' => route('ai-risk.index', [], false),
        'home' => route('home', [], false),
        'aiRiskCenter' => route('ai-risk-center', [], false),
        'riskMap' => route('risk-map', [], false),
        'rooms' => route('rooms.index', [], false),
        'guests' => route('guests.index', [], false),
        'reports' => route('reports.index', [], false),
        'bookingChangeRequests' => route('booking-change-requests.index', [], false),
        'settings' => route('settings.index', [], false),
        'logout' => route('logout', [], false),
    ]) !!}</script>
    <script id="dashboard-data" type="application/json">{!! Illuminate\Support\Js::encode($dashboardData) !!}</script>
</body>

</html>
