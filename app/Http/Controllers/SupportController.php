<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function help()
    {
        return view('support.help');
    }

    public function contact()
    {
        return view('support.contact');
    }

    public function rules()
    {
        return view('support.rules');
    }

    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:5000',
        ]);

        // For now, just redirect with success message
        // In a real app, you'd send an email or store in database
        return redirect()->route('support.contact')
            ->with('status', 'Your message has been sent! We\'ll get back to you soon.');
    }
}
