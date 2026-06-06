<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class BarcodeSettingController extends Controller
{
    public function index()
    {
        $barcodeType = Setting::get('barcode_type', 'CODE128');

        return view('settings.barcode', compact('barcodeType'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'barcode_type' => 'required|in:CODE128,EAN13,EAN8,CODE39,UPC',
        ]);

        Setting::set('barcode_type', $validated['barcode_type']);

        return redirect()->route('settings.barcode.index')
            ->with('success', 'Barcode settings saved.');
    }
}
