<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Seeder;

class AddMemberTitlePermissionToGroupsSeeder extends Seeder
{
    public function run(): void
    {
        $perm = 'can_edit_membertitle';
        Group::query()->chunkById(100, function ($groups) use ($perm) {
            foreach ($groups as $group) {
                $perms = $group->permissions ?? [];
                if (! in_array($perm, $perms, true)) {
                    $perms[] = $perm;
                    $group->permissions = array_values($perms);
                    $group->save();
                }
            }
        });
    }
}
