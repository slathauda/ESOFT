<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class PrinterSettingController extends Controller
{
    public function index()
    {
        $settings = [
            'name'        => Setting::get('printer.name', ''),
            'paper_size'  => Setting::get('printer.paper_size', 'a4'),
            'orientation' => Setting::get('printer.orientation', 'portrait'),
        ];

        return view('settings.printer', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'nullable|string|max:255',
            'paper_size'  => 'required|in:a4,half_letter,50mm,80mm,custom',
            'orientation' => 'required|in:portrait,landscape',
        ]);

        Setting::set('printer.name',        $validated['name'] ?? '');
        Setting::set('printer.paper_size',  $validated['paper_size']);
        Setting::set('printer.orientation', $validated['orientation']);

        return redirect()->route('settings.printer.index')
            ->with('success', 'Printer settings saved.');
    }
}
