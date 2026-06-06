<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InvoiceSettingController extends Controller
{
    private const PAPER_SIZES = [
        'a4'          => ['width' => 210, 'height' => 297],
        'half_letter' => ['width' => 140, 'height' => 216],
        '50mm'        => ['width' =>  50, 'height' => 200],
        '80mm'        => ['width' =>  80, 'height' => 200],
        'custom'      => null,
    ];

    public function index()
    {
        $settings = [
            'paper_size'         => Setting::get('invoice.paper_size', 'a4'),
            'paper_width'        => Setting::get('invoice.paper_width', '210'),
            'paper_height'       => Setting::get('invoice.paper_height', '297'),
            'show_logo'          => Setting::get('invoice.show_logo', '0'),
            'logo_path'          => Setting::get('invoice.logo_path', ''),
            'header_text'        => Setting::get('invoice.header_text', ''),
            'footer_text'        => Setting::get('invoice.footer_text', ''),
            'show_header'        => Setting::get('invoice.show_header', '1'),
            'show_footer'        => Setting::get('invoice.show_footer', '1'),
            'show_customer_info' => Setting::get('invoice.show_customer_info', '1'),
            'show_item_code'           => Setting::get('invoice.show_item_code', '0'),
            'show_product_description' => Setting::get('invoice.show_product_description', '0'),
        ];

        $logoUrl = $settings['logo_path']
            ? asset('storage/' . $settings['logo_path'])
            : null;

        return view('settings.invoice', compact('settings', 'logoUrl'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'paper_size'   => 'required|in:a4,half_letter,50mm,80mm,custom',
            'paper_width'  => 'required_if:paper_size,custom|nullable|numeric|min:20|max:500',
            'paper_height' => 'required_if:paper_size,custom|nullable|numeric|min:20|max:1000',
            'header_text'  => 'nullable|string|max:2000',
            'footer_text'  => 'nullable|string|max:2000',
        ]);

        $size = $validated['paper_size'];
        if ($size !== 'custom') {
            $dims   = self::PAPER_SIZES[$size];
            $width  = $dims['width'];
            $height = $dims['height'];
        } else {
            $width  = (int) $validated['paper_width'];
            $height = (int) $validated['paper_height'];
        }

        Setting::set('invoice.paper_size',         $size);
        Setting::set('invoice.paper_width',         (string) $width);
        Setting::set('invoice.paper_height',        (string) $height);
        Setting::set('invoice.header_text',         $validated['header_text'] ?? '');
        Setting::set('invoice.footer_text',         $validated['footer_text'] ?? '');
        Setting::set('invoice.show_logo',           $request->boolean('show_logo') ? '1' : '0');
        Setting::set('invoice.show_header',         $request->boolean('show_header') ? '1' : '0');
        Setting::set('invoice.show_footer',         $request->boolean('show_footer') ? '1' : '0');
        Setting::set('invoice.show_customer_info',  $request->boolean('show_customer_info') ? '1' : '0');
        Setting::set('invoice.show_item_code',           $request->boolean('show_item_code') ? '1' : '0');
        Setting::set('invoice.show_product_description', $request->boolean('show_product_description') ? '1' : '0');

        return redirect()->route('settings.invoice.index')
            ->with('success', 'Invoice settings saved.');
    }

    public function uploadLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $oldPath = Setting::get('invoice.logo_path', '');
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('logo')->store('invoice/logos', 'public');

        Setting::set('invoice.logo_path', $path);

        return redirect()->route('settings.invoice.index')
            ->with('success', 'Logo uploaded successfully.');
    }

    public function deleteLogo()
    {
        $path = Setting::get('invoice.logo_path', '');

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        Setting::set('invoice.logo_path', '');

        return redirect()->route('settings.invoice.index')
            ->with('success', 'Logo removed.');
    }
}
