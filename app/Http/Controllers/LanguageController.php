<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LanguageController extends Controller
{
    public function switch(Request $request, $locale)
    {
        // Validasi bahasa yang didukung
        $supportedLocales = ['en', 'id'];
        
        if (!in_array($locale, $supportedLocales)) {
            abort(404);
        }
        
        // Simpan pilihan bahasa dalam session
        Session::put('locale', $locale);
        
        // Redirect kembali ke halaman sebelumnya atau dashboard
        return redirect()->back() ?: redirect()->route('home');
    }
}
