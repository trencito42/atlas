<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cosmetic;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CosmeticAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin.access']);
    }

    public function index()
    {
        $cosmetics = Cosmetic::orderByDesc('created_at')->paginate(25);

        return view('admin.cosmetics.index', compact('cosmetics'));
    }

    public function create()
    {
        return view('admin.cosmetics.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|string|max:64',
            'name' => 'required|string|max:120',
            'slug' => 'nullable|string|max:160|unique:cosmetics,slug',
            'rarity' => 'required|string|max:40',
            'image' => 'nullable|image|max:2048',
            'price' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'data_json' => 'nullable|string',
        ]);
        $slug = $data['slug'] ?? Str::slug($data['name']);
        if (Cosmetic::where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }
        $payload = [
            'type' => $data['type'],
            'name' => $data['name'],
            'slug' => $slug,
            'rarity' => $data['rarity'],
            'price' => $data['price'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ];
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('cosmetics', 'public');
            $payload['image_path'] = '/storage/'.$path;
        }
        $payload['data'] = [];
        if (! empty($data['data_json'])) {
            try {
                $decoded = json_decode($data['data_json'], true, 512, JSON_THROW_ON_ERROR);
                $payload['data'] = $decoded ?: [];
            } catch (\Throwable $e) {
                return back()->withErrors(['data_json' => 'Invalid JSON: '.$e->getMessage()])->withInput();
            }
        }
        $cosmetic = Cosmetic::create($payload);

        return redirect()->route('admin.cosmetics.edit', $cosmetic)->with('status', 'Cosmetic created');
    }

    public function edit(Cosmetic $cosmetic)
    {
        return view('admin.cosmetics.edit', compact('cosmetic'));
    }

    public function update(Request $request, Cosmetic $cosmetic)
    {
        $data = $request->validate([
            'type' => 'required|string|max:64',
            'name' => 'required|string|max:120',
            'slug' => 'required|string|max:160|unique:cosmetics,slug,'.$cosmetic->id,
            'rarity' => 'required|string|max:40',
            'image' => 'nullable|image|max:2048',
            'price' => 'nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
            'data_json' => 'nullable|string',
        ]);
        $payload = [
            'type' => $data['type'],
            'name' => $data['name'],
            'slug' => $data['slug'],
            'rarity' => $data['rarity'],
            'price' => $data['price'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ];
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('cosmetics', 'public');
            $payload['image_path'] = '/storage/'.$path;
        }
        $payload['data'] = [];
        if (! empty($data['data_json'])) {
            try {
                $decoded = json_decode($data['data_json'], true, 512, JSON_THROW_ON_ERROR);
                $payload['data'] = $decoded ?: [];
            } catch (\Throwable $e) {
                return back()->withErrors(['data_json' => 'Invalid JSON: '.$e->getMessage()])->withInput();
            }
        }
        $cosmetic->update($payload);

        return redirect()->route('admin.cosmetics.edit', $cosmetic)->with('status', 'Cosmetic updated');
    }

    public function destroy(Cosmetic $cosmetic)
    {
        $cosmetic->delete();

        return redirect()->route('admin.cosmetics.index')->with('status', 'Cosmetic deleted');
    }
}
