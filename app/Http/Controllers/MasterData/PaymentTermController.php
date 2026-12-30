<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Models\MasterPaymentTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentTermController extends Controller
{
    public function index(Request $request)
    {
        $data = MasterPaymentTerm::query()
            ->where('company_id', Auth::user()->company_id)
            ->where('name', 'like', "%{$request->search}%")
            ->orderBy('id')
            ->paginate(10);

        return view('dashboard.master-data.payment-term.index', [
            'data' => $data,
        ]);
    }

    public function create()
    {
        return view('dashboard.master-data.payment-term.create', [
            'units' => MasterPaymentTerm::units(),
        ]);
    }

    public function store(Request $request)
    {
        $validate = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'value' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', Rule::in(array_keys(MasterPaymentTerm::units()))],
        ]);

        $store = MasterPaymentTerm::create([
            'name' => $validate['name'],
            'value' => $validate['value'],
            'unit' => $validate['unit'],
            'company_id' => Auth::user()->company_id,
        ]);

        if ($store) {
            return redirect()->route('dashboard.master-data.payment-term')->with('success', 'Berhasil menambahkan data tempo pembayaran');
        }

        return redirect()->route('dashboard.master-data.payment-term')->with('failed', 'Gagal menambahkan data tempo pembayaran');
    }

    public function edit($id)
    {
        $data = MasterPaymentTerm::query()
            ->where('company_id', Auth::user()->company_id)
            ->where('id', $id)
            ->first();

        if ($data) {
            return view('dashboard.master-data.payment-term.edit', [
                'data' => $data,
                'units' => MasterPaymentTerm::units(),
            ]);
        }

        return redirect()->route('dashboard.master-data.payment-term')->with('failed', 'Ups! Sepertinya Anda mengikuti tautan yang buruk. Jika menurut Anda ini adalah masalah kami, beri tahu kami.');
    }

    public function update(Request $request, $id)
    {
        $validate = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'value' => ['required', 'integer', 'min:1'],
            'unit' => ['required', 'string', Rule::in(array_keys(MasterPaymentTerm::units()))],
        ]);

        $update = MasterPaymentTerm::where('id', $id)
            ->where('company_id', Auth::user()->company_id)
            ->update([
                'name' => $validate['name'],
                'value' => $validate['value'],
                'unit' => $validate['unit'],
            ]);

        if ($update) {
            return redirect()->route('dashboard.master-data.payment-term')->with('success', 'Berhasil merubah data tempo pembayaran');
        }

        return redirect()->route('dashboard.master-data.payment-term')->with('failed', 'Gagal merubah data tempo pembayaran');
    }

    public function destroy($id)
    {
        $delete = MasterPaymentTerm::query()
            ->where('company_id', Auth::user()->company_id)
            ->where('id', $id)
            ->delete();

        if ($delete) {
            return redirect()->route('dashboard.master-data.payment-term')->with('success', 'Berhasil menghapus data tempo pembayaran');
        }

        return redirect()->route('dashboard.master-data.payment-term')->with('failed', 'Gagal menghapus data tempo pembayaran');
    }
}
