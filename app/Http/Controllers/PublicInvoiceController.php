<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\PropertySetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicInvoiceController extends Controller
{
    public function show(Request $request, Booking $booking): View
    {
        abort_unless($request->hasValidRelativeSignature(), 403);

        $booking->load(['guest:id,name,phone', 'room:id,name,price']);
        $propertySettings = PropertySetting::query()->firstOrCreate(
            ['identifier' => 'property'],
            [
                'property_name' => config('app.name'),
                'property_province' => 'Sumatera Barat',
            ],
        );

        return view('invoices.show', compact('booking', 'propertySettings'));
    }
}
