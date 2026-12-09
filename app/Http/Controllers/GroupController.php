<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\User;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function show(Request $request, $slug)
    {
        $group = Group::where('slug', $slug)->firstOrFail();
        $q = trim((string) $request->get('q', ''));

        $users = User::whereHas('groups', function($query) use ($group) {
                $query->where('groups.id', $group->id);
            })
            ->when($q !== '', function($qq) use ($q) {
                $qq->where(function($sub) use ($q){
                    $like = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%';
                    $sub->where('name','like',$like)
                        ->orWhere('steam_username','like',$like)
                        ->orWhere('email','like',$like)
                        ->orWhere('member_title','like',$like);
                });
            })
            ->withCount(['posts', 'topics']) // Add counts for user stats
            ->with(['groups'])
            ->orderBy('name')
            ->paginate(21) // Show 21 users per page (7 rows of 3 on desktop)
            ->appends(['q' => $q]);
        
        return view('groups.show', compact('group', 'users','q'));
    }
}
