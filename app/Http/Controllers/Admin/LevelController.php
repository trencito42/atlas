<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Level;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:Admin']);
    }

    public function index()
    {
        $levels = Level::ordered()->paginate(20);
        return view('admin.levels.index', compact('levels'));
    }

    public function create()
    {
        return view('admin.levels.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'min_xp' => 'required|integer|min:0',
            'max_xp' => 'nullable|integer|min:0',
            'color' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'required|integer|min:0',
            'is_default' => 'boolean',
        ]);

        Level::create($validated);

        return redirect()->route('admin.levels.index')->with('status', 'Level created successfully!');
    }

    public function show(Level $level)
    {
        //
    }

    public function edit(Level $level)
    {
        return view('admin.levels.edit', compact('level'));
    }

    public function update(Request $request, Level $level)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'min_xp' => 'required|integer|min:0',
            'max_xp' => 'nullable|integer|min:0',
            'color' => 'required|string|regex:/^#[0-9a-fA-F]{6}$/',
            'icon' => 'nullable|string|max:100',
            'sort_order' => 'required|integer|min:0',
            'is_default' => 'boolean',
        ]);

        $level->update($validated);

        return redirect()->route('admin.levels.index')->with('status', 'Level updated successfully!');
    }

    public function destroy(Level $level)
    {
        // Don't allow deleting if users are assigned to this level
        if ($level->users()->count() > 0) {
            return back()->withErrors(['error' => 'Cannot delete level with assigned users. Reassign users first.']);
        }

        $level->delete();

        return redirect()->route('admin.levels.index')->with('status', 'Level deleted successfully!');
    }

    public function updateXpSettings(Request $request)
    {
        $validated = $request->validate([
            'xp_per_post' => 'required|integer|min:0|max:100',
            'xp_per_status_update' => 'required|integer|min:0|max:50',
            'xp_per_like_received' => 'required|integer|min:0|max:50',
            'xp_per_like_given' => 'required|integer|min:0|max:25',
            'xp_per_status_like_received' => 'required|integer|min:0|max:50',
            'xp_per_status_like_given' => 'required|integer|min:0|max:25',
            'xp_per_daily_login' => 'required|integer|min:0|max:50',
        ]);

        // Store XP settings in config or database
        // For now, we'll use Laravel's config system with a custom config file
        $configPath = config_path('xp.php');
        $config = [
            'per_post' => $validated['xp_per_post'],
            'per_status_update' => $validated['xp_per_status_update'],
            'per_like_received' => $validated['xp_per_like_received'],
            'per_like_given' => $validated['xp_per_like_given'],
            'per_status_like_received' => $validated['xp_per_status_like_received'],
            'per_status_like_given' => $validated['xp_per_status_like_given'],
            'per_daily_login' => $validated['xp_per_daily_login'],
        ];

        // Write to config file
        $content = "<?php\n\nreturn " . var_export($config, true) . ";\n";
        file_put_contents($configPath, $content);

        return redirect()->route('admin.levels.index')->with('status', 'XP settings updated successfully!');
    }
}
