<?php

use App\Models\Topic;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->string('slug')->unique()->after('title');
        });

        // Populate existing topics with slugs
        $topics = Topic::all();
        foreach ($topics as $topic) {
            $slug = Str::slug($topic->title);
            $originalSlug = $slug;
            $counter = 1;

            // Ensure uniqueness
            while (Topic::where('slug', $slug)->where('id', '!=', $topic->id)->exists()) {
                $slug = $originalSlug.'-'.$counter;
                $counter++;
            }

            $topic->update(['slug' => $slug]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('topics', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
