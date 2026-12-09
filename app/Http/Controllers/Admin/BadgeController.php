<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BadgeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.access']);
    }

    public function index(Request $request)
    {
        $badges = Badge::orderBy('name')->paginate(30);
        $users = collect();
        if ($q = $request->get('q')) {
            $users = User::where('name', 'like', "%{$q}%")->orderBy('name')->limit(10)->get();
        }
        if ($request->boolean('ajax')) {
            return response()->json($users->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'avatar_url' => $u->avatar_url,
                ];
            }));
        }

        return view('admin.badges.index', compact('badges', 'users'));
    }

    public function importFromStorage()
    {
        $dir = storage_path('badges');
        if (! is_dir($dir)) {
            return back()->withErrors(['error' => "Directory {$dir} not found."]);
        }
        $files = array_values(array_filter(scandir($dir), function ($f) use ($dir) {
            return is_file($dir.DIRECTORY_SEPARATOR.$f);
        }));
        $created = 0;
        foreach ($files as $file) {
            $path = $dir.DIRECTORY_SEPARATOR.$file;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (! in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) {
                continue;
            }
            $name = pathinfo($file, PATHINFO_FILENAME);
            $slug = Str::slug($name);
            Badge::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => ucwords(str_replace(['-', '_'], ' ', $name)),
                    'image_path' => '/storage/badges/'.$file,
                    'is_active' => true,
                ]
            ) && $created++;
        }

        return back()->with('status', "Imported/ensured {$created} badges");
    }

    public function assign(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'badge_id' => ['required', 'exists:badges,id'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $user = User::findOrFail($validated['user_id']);
        $badge = Badge::findOrFail($validated['badge_id']);
        $user->badges()->syncWithoutDetaching([
            $badge->id => [
                'awarded_at' => now(),
                'awarded_by' => auth()->id(),
                'note' => $validated['note'] ?? null,
            ],
        ]);

        return back()->with('status', "Badge '{$badge->name}' assigned to {$user->name}");
    }

    public function revoke(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'badge_id' => ['required', 'exists:badges,id'],
        ]);
        $user = User::findOrFail($validated['user_id']);
        $badge = Badge::findOrFail($validated['badge_id']);
        $user->badges()->detach($badge->id);

        return back()->with('status', "Badge '{$badge->name}' revoked from {$user->name}");
    }
}
