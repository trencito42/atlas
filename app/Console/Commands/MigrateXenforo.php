<?php
// Artisan command: php artisan migrate:xenforo
// Migrează date COMPLETE din baza XenForo în platformă
// Importă: utilizatori, forumuri (cu ierarhie), subiecte, postări
// Păstrează toate relațiile și metadata

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\Forum;
use App\Models\Topic;
use App\Models\Post;
use Carbon\Carbon;

class MigrateXenforo extends Command
{
    protected $signature = 'migrate:xenforo {--skip-emails : Nu trimite emailuri de resetare}';
    protected $description = 'Migrare COMPLETĂ din baza XenForo în platformă';

    private $userMap = [];
    private $forumMap = [];
    private $topicMap = [];
    private $nodeMap = [];

    public function handle()
    {
        $this->info('========================================');
        $this->info('MIGRARE XENFORO -> PLATFORM');
        $this->info('========================================');
        $this->newLine();

        if (!$this->confirm('Această operațiune va importa toate datele din XenForo. Continuăm?')) {
            $this->info('Operațiune anulată.');
            return;
        }

        try {
            // Conectare la baza XenForo
            $xenforo = DB::connection('xenforo');
            
            // Testează conexiunea
            $xenforo->getPdo();
            $this->info('✓ Conexiune reușită la baza XenForo');
            $this->newLine();

            // 1. Migrare utilizatori
            $this->migrateUsers($xenforo);
            $this->newLine();

            // 2. Migrare noduri și forumuri
            $this->migrateNodesAndForums($xenforo);
            $this->newLine();

            // 3. Migrare subiecte (threads -> topics)
            $this->migrateThreads($xenforo);
            $this->newLine();

            // 4. Migrare postări
            $this->migratePosts($xenforo);
            $this->newLine();

            $this->info('========================================');
            $this->info('✓ MIGRARE COMPLETĂ CU SUCCES!');
            $this->info('========================================');
            $this->newLine();
            
            $this->displayStats();

        } catch (\Exception $e) {
            $this->error('❌ EROARE la migrare: ' . $e->getMessage());
            $this->error('Stack trace: ' . $e->getTraceAsString());
            return 1;
        }

        return 0;
    }

    private function migrateUsers($xenforo)
    {
        $this->info('📋 STEP 1: Migrez utilizatorii...');
        
        $users = $xenforo->table('xf_user')->get();
        $bar = $this->output->createProgressBar(count($users));
        $bar->start();

        $imported = 0;
        $skipped = 0;

        foreach ($users as $xuser) {
            try {
                // Verifică dacă userul există deja (după email)
                $existingUser = User::where('email', $xuser->email)->first();
                
                if ($existingUser) {
                    $this->userMap[$xuser->user_id] = $existingUser->id;
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                // Creează utilizator nou
                $user = User::create([
                    'name' => $xuser->username,
                    'email' => $xuser->email,
                    'password' => Hash::make(Str::random(32)), // Parolă random
                    'email_verified_at' => $xuser->user_state === 'valid' ? now() : null,
                    'created_at' => Carbon::createFromTimestamp($xuser->register_date),
                    'last_seen' => $xuser->last_activity ? Carbon::createFromTimestamp($xuser->last_activity) : null,
                    'bio' => $xuser->custom_title ?? null,
                    'avatar' => $xuser->avatar_date > 0 ? "xenforo/avatars/{$xuser->user_id}.jpg" : null,
                ]);

                $this->userMap[$xuser->user_id] = $user->id;
                $imported++;

            } catch (\Exception $e) {
                $this->newLine();
                $this->warn("Eroare user {$xuser->username}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Utilizatori importați: {$imported}, săriți: {$skipped}");
    }

    private function migrateNodesAndForums($xenforo)
    {
        $this->info('📋 STEP 2: Migrez forumurile și ierarhia...');
        
        // Mai întâi, obținem toate nodurile (categori + forumuri)
        $nodes = $xenforo->table('xf_node')
            ->orderBy('parent_node_id')
            ->orderBy('display_order')
            ->get();

        $forums = $xenforo->table('xf_forum')
            ->get()
            ->keyBy('node_id');

        $bar = $this->output->createProgressBar(count($nodes));
        $bar->start();

        $imported = 0;

        foreach ($nodes as $node) {
            try {
                // Verifică dacă este forum sau categorie
                $forumData = $forums->get($node->node_id);
                $isCategory = $node->node_type_id === 'Category';

                // Determină parent_id în baza noastră
                $parentId = null;
                if ($node->parent_node_id > 0 && isset($this->nodeMap[$node->parent_node_id])) {
                    $parentId = $this->nodeMap[$node->parent_node_id];
                }

                $forum = Forum::create([
                    'name' => $node->title,
                    'description' => $node->description ?? '',
                    'parent_id' => $parentId,
                    'type' => $isCategory ? 'category' : 'forum',
                    'sort_order' => $node->display_order ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $this->nodeMap[$node->node_id] = $forum->id;
                $this->forumMap[$node->node_id] = $forum->id;
                $imported++;

            } catch (\Exception $e) {
                $this->newLine();
                $this->warn("Eroare forum {$node->title}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Forumuri importate: {$imported}");
    }

    private function migrateThreads($xenforo)
    {
        $this->info('📋 STEP 3: Migrez subiectele (threads -> topics)...');
        
        $threads = $xenforo->table('xf_thread')
            ->where('discussion_state', 'visible') // Doar thread-uri vizibile
            ->get();

        $bar = $this->output->createProgressBar(count($threads));
        $bar->start();

        $imported = 0;
        $skipped = 0;

        foreach ($threads as $thread) {
            try {
                // Verifică dacă avem forum și user valid
                if (!isset($this->forumMap[$thread->node_id])) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                if (!isset($this->userMap[$thread->user_id])) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                $topic = Topic::create([
                    'forum_id' => $this->forumMap[$thread->node_id],
                    'user_id' => $this->userMap[$thread->user_id],
                    'title' => $thread->title,
                    'slug' => Str::slug($thread->title),
                    'is_sticky' => (bool)$thread->sticky,
                    'is_locked' => !(bool)$thread->discussion_open,
                    'views' => $thread->view_count ?? 0,
                    'created_at' => Carbon::createFromTimestamp($thread->post_date),
                    'updated_at' => Carbon::createFromTimestamp($thread->last_post_date),
                    'last_post_at' => Carbon::createFromTimestamp($thread->last_post_date),
                ]);

                $this->topicMap[$thread->thread_id] = $topic->id;
                $imported++;

            } catch (\Exception $e) {
                $this->newLine();
                $this->warn("Eroare thread {$thread->title}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Subiecte importate: {$imported}, sărite: {$skipped}");
    }

    private function migratePosts($xenforo)
    {
        $this->info('📋 STEP 4: Migrez postările...');
        
        $posts = $xenforo->table('xf_post')
            ->where('message_state', 'visible')
            ->orderBy('post_date')
            ->get();

        $bar = $this->output->createProgressBar(count($posts));
        $bar->start();

        $imported = 0;
        $skipped = 0;

        foreach ($posts as $xpost) {
            try {
                // Verifică dacă avem topic și user valid
                if (!isset($this->topicMap[$xpost->thread_id])) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                if (!isset($this->userMap[$xpost->user_id])) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                Post::create([
                    'topic_id' => $this->topicMap[$xpost->thread_id],
                    'user_id' => $this->userMap[$xpost->user_id],
                    'content' => $xpost->message,
                    'created_at' => Carbon::createFromTimestamp($xpost->post_date),
                    'updated_at' => $xpost->last_edit_date > 0 
                        ? Carbon::createFromTimestamp($xpost->last_edit_date) 
                        : Carbon::createFromTimestamp($xpost->post_date),
                    'edited_at' => $xpost->last_edit_date > 0 
                        ? Carbon::createFromTimestamp($xpost->last_edit_date) 
                        : null,
                ]);

                $imported++;

            } catch (\Exception $e) {
                $this->newLine();
                $this->warn("Eroare post #{$xpost->post_id}: " . $e->getMessage());
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("✓ Postări importate: {$imported}, sărite: {$skipped}");
    }

    private function displayStats()
    {
        $this->info('STATISTICI FINALE:');
        $this->table(
            ['Tip', 'Total'],
            [
                ['Utilizatori', User::count()],
                ['Forumuri', Forum::count()],
                ['Subiecte', Topic::count()],
                ['Postări', Post::count()],
            ]
        );
    }
}
