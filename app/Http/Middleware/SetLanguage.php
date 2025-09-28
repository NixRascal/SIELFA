<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Daftar bahasa yang didukung
        $supportedLocales = ['en', 'id'];
        
        // Ambil bahasa dari parameter URL, session, atau default
        $locale = $request->get('lang') ?: Session::get('locale') ?: config('app.locale');
        
        // Validasi bahasa yang didukung
        if (!in_array($locale, $supportedLocales)) {
            $locale = config('app.locale');
        }
        
        // Set bahasa aplikasi
        App::setLocale($locale);
        
        // Simpan pilihan bahasa dalam session
        if ($request->has('lang')) {
            Session::put('locale', $locale);
        }
        
        return $next($request);
    }
}
