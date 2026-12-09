<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SidebarWidget;
use App\Models\Topic;
use App\Models\Post;
use Illuminate\Http\Request;

class SidebarWidgetController extends Controller
{
    public function __construct()
    {
        // Access controlled by routes group middleware 'admin.access'
    }

    public function index()
    {
        $widgets = SidebarWidget::orderBy('location')->orderBy('position')->get();
        return view('admin.sidebar.index', compact('widgets'));
    }

    public function create()
    {
        return view('admin.sidebar.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        SidebarWidget::create($data);
        return redirect()->route('admin.sidebar.index')->with('status', 'Widget created.');
    }

    public function edit(SidebarWidget $sidebar)
    {
        return view('admin.sidebar.edit', ['widget' => $sidebar]);
    }

    public function update(Request $request, SidebarWidget $sidebar)
    {
        $data = $this->validateData($request);
        $sidebar->update($data);
        return redirect()->route('admin.sidebar.index')->with('status', 'Widget updated.');
    }

    public function destroy(SidebarWidget $sidebar)
    {
        $sidebar->delete();
        return redirect()->route('admin.sidebar.index')->with('status', 'Widget removed.');
    }

    protected function validateData(Request $request): array
    {
        $validated = $request->validate([
            'location' => ['required', 'string', 'max:50'],
            'type' => ['required', 'in:selected_topics,latest_topics,latest_posts,latest_status_updates,custom_html,server_players'],
            'title' => ['nullable', 'string', 'max:120'],
            'position' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['nullable'], // JSON string or array
        ]);

        // normalize settings to array
        $settings = $validated['settings'] ?? null;
        if (is_string($settings) && $settings !== '') {
            $decoded = json_decode($settings, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $validated['settings'] = $decoded;
            } else {
                // fallback: store as raw string under key 'raw'
                $validated['settings'] = ['raw' => $settings];
            }
        }
        if (!isset($validated['is_active'])) {
            $validated['is_active'] = false;
        }
        return $validated;
    }
}

