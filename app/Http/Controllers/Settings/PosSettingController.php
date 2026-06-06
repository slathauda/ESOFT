<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class PosSettingController extends Controller
{
    public function index()
    {
        $settings = [
            'print_invoice_automatically' => Setting::get('pos.print_invoice_automatically', '0'),
            'invoice_number_prefix'       => Setting::get('pos.invoice_number_prefix', 'INV-'),
            'purchase_order_prefix'       => Setting::get('pos.purchase_order_prefix', 'PO-'),
            'sales_return_prefix'         => Setting::get('pos.sales_return_prefix', 'RET-'),
            'grn_prefix'                  => Setting::get('pos.grn_prefix', 'GRN-'),
            'stock_picking_type'          => Setting::get('pos.stock_picking_type', 'fifo'),
            'screen_layout'               => Setting::get('pos.screen_layout', 'layout_01'),
        ];

        return view('settings.pos', compact('settings'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'invoice_number_prefix' => 'required|string|max:20',
            'purchase_order_prefix' => 'required|string|max:20',
            'sales_return_prefix'   => 'required|string|max:20',
            'grn_prefix'            => 'required|string|max:20',
            'stock_picking_type'    => 'required|in:fifo,lifo',
            'screen_layout'         => 'required|in:layout_01,layout_02',
        ]);

        Setting::set('pos.print_invoice_automatically', $request->boolean('print_invoice_automatically') ? '1' : '0');
        Setting::set('pos.invoice_number_prefix',       $validated['invoice_number_prefix']);
        Setting::set('pos.purchase_order_prefix',       $validated['purchase_order_prefix']);
        Setting::set('pos.sales_return_prefix',         $validated['sales_return_prefix']);
        Setting::set('pos.grn_prefix',                  $validated['grn_prefix']);
        Setting::set('pos.stock_picking_type',          $validated['stock_picking_type']);
        Setting::set('pos.screen_layout',               $validated['screen_layout']);

        return redirect()->route('settings.pos.index')
            ->with('success', 'POS settings saved.');
    }
}
