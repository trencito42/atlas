<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShortenedUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UrlShortenerController extends Controller
{
    /**
     * Display a listing of shortened URLs
     */
    public function index()
    {
        $urls = ShortenedUrl::with('creator')
            ->latest()
            ->paginate(20);

        return view('admin.url-shortener.index', compact('urls'));
    }

    /**
     * Show the form for creating a new shortened URL
     */
    public function create()
    {
        return view('admin.url-shortener.create');
    }

    /**
     * Store a newly created shortened URL
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'original_url' => 'required|url|max:2048',
            'short_keyword' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9-_]+$/',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'expires_at' => 'nullable|date|after:now'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $preferredKeyword = $request->input('short_keyword');
        
        // Check for route conflicts
        if ($preferredKeyword && ShortenedUrl::conflictsWithRoute($preferredKeyword)) {
            return redirect()->back()
                ->withErrors(['short_keyword' => 'This keyword conflicts with an existing route.'])
                ->withInput();
        }

        // Check if keyword already exists
        if ($preferredKeyword && ShortenedUrl::where('short_keyword', $preferredKeyword)->exists()) {
            return redirect()->back()
                ->withErrors(['short_keyword' => 'This keyword is already taken.'])
                ->withInput();
        }

        $keyword = ShortenedUrl::generateUniqueKeyword($preferredKeyword);

        $shortenedUrl = ShortenedUrl::create([
            'original_url' => $request->input('original_url'),
            'short_keyword' => $keyword,
            'created_by' => auth()->id(),
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'expires_at' => $request->input('expires_at')
        ]);

        return redirect()->route('admin.url-shortener.index')
            ->with('success', "URL shortened successfully! Short URL: " . $shortenedUrl->shortened_url);
    }

    /**
     * Display the specified shortened URL
     */
    public function show(ShortenedUrl $shortenedUrl)
    {
        $shortenedUrl->load('creator');
        return view('admin.url-shortener.show', compact('shortenedUrl'));
    }

    /**
     * Show the form for editing the specified shortened URL
     */
    public function edit(ShortenedUrl $shortenedUrl)
    {
        return view('admin.url-shortener.edit', compact('shortenedUrl'));
    }

    /**
     * Update the specified shortened URL
     */
    public function update(Request $request, ShortenedUrl $shortenedUrl)
    {
        $validator = Validator::make($request->all(), [
            'original_url' => 'required|url|max:2048',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean',
            'expires_at' => 'nullable|date|after:now'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $shortenedUrl->update($request->only([
            'original_url',
            'title', 
            'description',
            'is_active',
            'expires_at'
        ]));

        return redirect()->route('admin.url-shortener.index')
            ->with('success', 'Shortened URL updated successfully!');
    }

    /**
     * Remove the specified shortened URL
     */
    public function destroy(ShortenedUrl $shortenedUrl)
    {
        $shortenedUrl->delete();

        return redirect()->route('admin.url-shortener.index')
            ->with('success', 'Shortened URL deleted successfully!');
    }

    /**
     * Toggle the active status of a shortened URL
     */
    public function toggle(ShortenedUrl $shortenedUrl)
    {
        $shortenedUrl->update(['is_active' => !$shortenedUrl->is_active]);

        $status = $shortenedUrl->is_active ? 'activated' : 'deactivated';
        
        return redirect()->back()
            ->with('success', "Shortened URL {$status} successfully!");
    }
}
