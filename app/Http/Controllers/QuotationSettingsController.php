<?php

// ============================================================
// FILE: app/Http/Controllers/Quotation/QuotationSettingsController.php
// ============================================================
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\QuotationSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class QuotationSettingsController extends Controller
{
    /**
     * Display the quotation settings page.
     */
    public function index()
    {
        $branchId = auth()->user()->branch_id;
        $data = QuotationSetting::allSettings($branchId);
        $settings = QuotationSetting::withoutGlobalScopes()->where('branch_id', $branchId)->get();

        return view('pages.settings.quotation-setting.index', compact('settings', 'branchId', 'data'));
    }

    /**
     * Save all quotation settings.
     */
    public function update(Request $request)
    {

        $branchId = auth()->user()->branch_id;

        $validated = $request->validate([
            'theme_color'      => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color'  => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'header_text_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'prefix'           => ['nullable', 'string', 'max:10', 'alpha_dash'],
            'next_number'      => ['nullable', 'integer', 'min:1'],
            'number_padding'   => ['nullable', 'integer', 'min:3', 'max:10'],
            'terms'            => ['nullable', 'string'],
            'company_address'  => ['nullable', 'string', 'max:500'],
            'company_name'     => ['nullable', 'string', 'max:150'],
            'company_phone'    => ['nullable', 'string', 'max:30'],
            'company_email'    => ['nullable', 'email'],
            'company_gstin'    => ['nullable', 'string', 'max:20'],
            'bank_name'        => ['nullable', 'string', 'max:100'],
            'bank_account'     => ['nullable', 'string', 'max:30'],
            'account_name'     => ['nullable', 'string', 'max:150'],
            'bank_ifsc'        => ['nullable', 'string', 'max:15'],
            'bank_branch'      => ['nullable', 'string', 'max:150'],
            'bank_upi'         => ['nullable', 'string', 'max:100'],
            'watermark_text'   => ['nullable', 'string', 'max:50'],
            'show_watermark'   => ['nullable'],
            'page_margin_top'      => ['nullable', 'integer', 'min:0', 'max:50'],
            'page_margin_right'    => ['nullable', 'integer', 'min:0', 'max:50'],
            'page_margin_bottom'   => ['nullable', 'integer', 'min:0', 'max:50'],
            'page_margin_left'     => ['nullable', 'integer', 'min:0', 'max:50'],
            'header_padding_y'     => ['nullable', 'integer', 'min:0', 'max:60'],
            'header_padding_x'     => ['nullable', 'integer', 'min:0', 'max:60'],
            'meta_padding_y'       => ['nullable', 'integer', 'min:0', 'max:40'],
            'meta_padding_x'       => ['nullable', 'integer', 'min:0', 'max:60'],
            'meta_margin_y'        => ['nullable', 'integer', 'min:0', 'max:40'],
            'meta_row_padding_y'   => ['nullable', 'integer', 'min:0', 'max:20'],
            'party_head_padding_y' => ['nullable', 'integer', 'min:0', 'max:40'],
            'party_head_padding_x' => ['nullable', 'integer', 'min:0', 'max:60'],
            'party_body_padding_y' => ['nullable', 'integer', 'min:0', 'max:40'],
            'party_body_padding_x' => ['nullable', 'integer', 'min:0', 'max:60'],
            'party_margin_y'       => ['nullable', 'integer', 'min:0', 'max:40'],
            'table_cell_padding_y' => ['nullable', 'integer', 'min:0', 'max:40'],
            'table_cell_padding_x' => ['nullable', 'integer', 'min:0', 'max:60'],
            'bottom_padding_y'     => ['nullable', 'integer', 'min:0', 'max:60'],
            'bottom_padding_x'     => ['nullable', 'integer', 'min:0', 'max:60'],
            'notes_margin_top'         => ['nullable', 'integer', 'min:0', 'max:60'],
            'notes_padding_y'          => ['nullable', 'integer', 'min:0', 'max:60'],
            'notes_padding_x'          => ['nullable', 'integer', 'min:0', 'max:60'],
            'payment_terms_margin_top' => ['nullable', 'integer', 'min:0', 'max:60'],
            'payment_terms_padding_y'  => ['nullable', 'integer', 'min:0', 'max:60'],
            'payment_terms_padding_x'  => ['nullable', 'integer', 'min:0', 'max:60'],
            'bank_details_margin_top'  => ['nullable', 'integer', 'min:0', 'max:60'],
            'bank_details_padding_y'   => ['nullable', 'integer', 'min:0', 'max:60'],
            'bank_details_padding_x'   => ['nullable', 'integer', 'min:0', 'max:60'],
            'font_family'              => ['nullable', 'string', 'in:DejaVu Sans,Inter,Verdana,Arial,Georgia,Times New Roman'],
            'section_header_bg'        => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'border_color'             => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'border_size'              => ['nullable', 'integer', 'min:0', 'max:5'],
            'signature_height'         => ['nullable', 'integer', 'min:20', 'max:200'],
            'signature_width'          => ['nullable', 'integer', 'min:40', 'max:320'],
            'signature_align'          => ['nullable', 'string', 'in:left,center,right'],
            'signature_align_v'        => ['nullable', 'string', 'in:top,middle,bottom'],
            'header_align_h'           => ['nullable', 'string', 'in:left,center,right'],
            'header_align_v'           => ['nullable', 'string', 'in:top,middle,bottom'],
            'meta_align_h'             => ['nullable', 'string', 'in:left,center,right'],
            'meta_align_v'             => ['nullable', 'string', 'in:top,middle,bottom'],
            'party_align_h'            => ['nullable', 'string', 'in:left,center,right'],
            'party_align_v'            => ['nullable', 'string', 'in:top,middle,bottom'],
            'table_align_h'            => ['nullable', 'string', 'in:left,center,right'],
            'table_align_v'            => ['nullable', 'string', 'in:top,middle,bottom'],
            'notes_align_h'            => ['nullable', 'string', 'in:left,center,right'],
            'notes_align_v'            => ['nullable', 'string', 'in:top,middle,bottom'],
            'payment_terms_align_h'    => ['nullable', 'string', 'in:left,center,right'],
            'payment_terms_align_v'    => ['nullable', 'string', 'in:top,middle,bottom'],
            'bank_details_align_h'     => ['nullable', 'string', 'in:left,center,right'],
            'bank_details_align_v'     => ['nullable', 'string', 'in:top,middle,bottom'],
            'logo'             => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg', 'max:2048'],
            'signature'        => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
        ]);

        // ─── Handle file uploads ──────────────────────────────
        foreach (['logo', 'signature'] as $fileField) {

    if ($request->hasFile($fileField)) {

        // Delete old file
        $oldPath = QuotationSetting::get(
            $fileField,
            $branchId
        );

        if ($oldPath && file_exists(public_path($oldPath))) {
            unlink(public_path($oldPath));
        }

        $file = $request->file($fileField);

        $filename = time().'_'.$file->getClientOriginalName();

        $file->move(
            public_path("uploads/quotation/{$fileField}"),
            $filename
        );

        $path = "uploads/quotation/{$fileField}/".$filename;

        QuotationSetting::set(
            $fileField,
            $path,
            $branchId
        );
    }
}

        // ─── Save text/color settings ─────────────────────────
        $textSettings = array_diff_key($validated, array_flip(['logo', 'signature']));
        $textSettings['show_watermark'] = $request->boolean('show_watermark') ? '1' : '0';

        foreach ($textSettings as $key => $value) {
            QuotationSetting::set($key, $value ?? '', $branchId);
        }

        return back()->with('success', 'Quotation settings saved successfully.');
    }

    /**
     * Delete a specific file (logo or signature).
     */
    public function deleteFile(Request $request, string $type)
    {

        abort_unless(in_array($type, ['logo', 'signature']), 404);

        $branchId = auth()->user()->branch_id;
        $path = QuotationSetting::get($type, $branchId);

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        QuotationSetting::set($type, null, $branchId);

        return response()->json(['success' => true]);
    }


    // ─── API endpoint for mobile ──────────────────────────────
    public function apiIndex()
    {
        $settings = QuotationSetting::allSettings(auth()->user()->branch_id);

        return response()->json(['data' => $settings]);
    }

    public function facebookIntegration()
    {
        return view('pages.settings.facebook-integration.index');
    }
}
