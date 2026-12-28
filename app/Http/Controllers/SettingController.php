<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SettingController extends Controller
{
    public function edit()
    {
        abort_unless(Auth::user()?->is_owner, 403, 'Halaman ini hanya dapat diakses oleh owner.');

        $company = Auth::user()->company;

        $setting = Setting::query()->firstOrCreate(
            ['company_id' => $company->id],
            ['is_auto_print' => true]
        );

        return view('dashboard.company.setting', [
            'company' => $company,
            'setting' => $setting,
        ]);
    }

    public function update(Request $request)
    {
        abort_unless(Auth::user()?->is_owner, 403, 'Halaman ini hanya dapat diakses oleh owner.');

        $validate = $request->validate([
            'is_auto_print' => 'required|boolean',
        ]);

        $company = Auth::user()->company;

        $setting = Setting::query()->firstOrNew([
            'company_id' => $company->id,
        ]);
        $setting->is_auto_print = (bool) $validate['is_auto_print'];
        $setting->save();

        // Reset relasi agar nilai terbaru langsung terbaca jika dipakai kembali.
        $company->setRelation('setting', $setting);

        return redirect()->route('dashboard.company.setting')->with('success', 'Berhasil memperbarui pengaturan company');
    }
}
