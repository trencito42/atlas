<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if slug column already exists
        if (!Schema::hasColumn('groups', 'slug')) {
            Schema::table('groups', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('name');
            });
        }
        
        // Populate slugs for existing groups
        $groups = \App\Models\Group::whereNull('slug')->orWhere('slug', '')->get();
        foreach ($groups as $group) {
            $slug = \Illuminate\Support\Str::slug($group->name);
            $originalSlug = $slug;
            $counter = 1;
            
            // Ensure unique slug
            while (\App\Models\Group::where('slug', $slug)->where('id', '!=', $group->id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }
            
            $group->update(['slug' => $slug]);
        }
        
        // Now add the unique constraint
        try {
            Schema::table('groups', function (Blueprint $table) {
                $table->string('slug')->nullable(false)->change();
                $table->unique('slug');
            });
        } catch (\Exception $e) {
            // Unique constraint might already exist, ignore the error
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
