<?php

namespace App\Http\Controllers;

use App\Models\Cosmetic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CosmeticController extends Controller
{
    public function index()
    {
        $items = Cosmetic::where('is_active', true)->orderBy('rarity')->get();
        $owned = [];
        if (auth()->check()) {
            $owned = auth()->user()->cosmetics()->pluck('cosmetic_id')->all();
        }
        return view('cosmetics.index', compact('items','owned'));
    }

    public function equip(Cosmetic $cosmetic)
    {
        $user = Auth::user();
        abort_unless($user, 403);
        // Attach if not owned (free items only for now)
        if (!$user->cosmetics()->where('cosmetics.id', $cosmetic->id)->exists()) {
            if ($cosmetic->price > 0) {
                return back()->withErrors(['You do not own this cosmetic.']);
            }
            $user->cosmetics()->attach($cosmetic->id, ['is_equipped' => false]);
        }
        // Unequip others of same type
        $user->cosmetics()->where('type', $cosmetic->type)->updateExistingPivot($user->cosmetics()->where('type',$cosmetic->type)->pluck('cosmetics.id')->all(), ['is_equipped' => false]);
        // Equip selected
        $user->cosmetics()->updateExistingPivot($cosmetic->id, ['is_equipped' => true]);
        if (request()->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'equipped_id' => $cosmetic->id,
                'type' => $cosmetic->type,
                'data' => $cosmetic->data,
                'html' => view('components.cosmetics.preview', ['user' => $user])->render(),
            ]);
        }
        return back()->with('status', 'Cosmetic equipped');
    }

    public function unequip(Cosmetic $cosmetic)
    {
        $user = Auth::user();
        abort_unless($user, 403);
        if ($user->cosmetics()->where('cosmetics.id',$cosmetic->id)->exists()) {
            $user->cosmetics()->updateExistingPivot($cosmetic->id, ['is_equipped' => false]);
        }
        if (request()->wantsJson()) {
            return response()->json([
                'status' => 'ok',
                'unequipped_id' => $cosmetic->id,
                'type' => $cosmetic->type,
                'html' => view('components.cosmetics.preview', ['user' => $user])->render(),
            ]);
        }
        return back()->with('status', 'Cosmetic unequipped');
    }
}
