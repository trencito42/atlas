<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class BanController extends Controller
{
    /**
     * Show the banned user page.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        
        if (!$user || !$user->is_site_banned) {
            return redirect()->route('home');
        }
        
        return view('banned');
    }
}