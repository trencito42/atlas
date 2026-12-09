<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\SitemapGenerator;
use Spatie\Sitemap\Tags\Url;
use App\Models\Server;
use App\Models\Forum;
use App\Models\Topic;
use App\Models\SubscriptionPlan;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate the sitemap for the website';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Generating sitemap...');
        
        $sitemap = SitemapGenerator::create(config('app.url'))
            ->getSitemap();
        
        // Add high-priority static pages
        $sitemap->add(Url::create('/')
                ->setPriority(1.0)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
                
        $sitemap->add(Url::create('/servers')
                ->setPriority(0.9)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
                
        $sitemap->add(Url::create('/forums')
                ->setPriority(0.9)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
                
        $sitemap->add(Url::create('/leaderboard')
                ->setPriority(0.8)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
                
        $sitemap->add(Url::create('/subscriptions/plans')
                ->setPriority(0.8)
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
        
        // Add dynamic content
        // Add servers
        if (class_exists('App\Models\Server')) {
            $this->info('Adding servers to sitemap...');
            try {
                Server::all()->each(function (Server $server) use ($sitemap) {
                    $sitemap->add(Url::create("/servers/{$server->slug}")
                        ->setPriority(0.8)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
                });
            } catch (\Exception $e) {
                $this->error('Error adding servers: ' . $e->getMessage());
            }
        }
        
        // Add forums
        if (class_exists('App\Models\Forum')) {
            $this->info('Adding forums to sitemap...');
            try {
                Forum::all()->each(function (Forum $forum) use ($sitemap) {
                    $sitemap->add(Url::create("/forums/{$forum->slug}")
                        ->setPriority(0.7)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
                });
            } catch (\Exception $e) {
                $this->error('Error adding forums: ' . $e->getMessage());
            }
        }
        
        // Add topics (with pagination)
        if (class_exists('App\Models\Topic')) {
            $this->info('Adding topics to sitemap...');
            try {
                Topic::latest()->limit(1000)->get()->each(function (Topic $topic) use ($sitemap) {
                    $sitemap->add(Url::create("/topics/{$topic->id}")
                        ->setPriority(0.6)
                        ->setLastModificationDate($topic->updated_at)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
                });
            } catch (\Exception $e) {
                $this->error('Error adding topics: ' . $e->getMessage());
            }
        }
        
        // Add subscription plans
        if (class_exists('App\Models\SubscriptionPlan')) {
            $this->info('Adding subscription plans to sitemap...');
            try {
                SubscriptionPlan::active()->get()->each(function (SubscriptionPlan $plan) use ($sitemap) {
                    $sitemap->add(Url::create("/subscriptions/plans/{$plan->slug}")
                        ->setPriority(0.7)
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY));
                });
            } catch (\Exception $e) {
                $this->error('Error adding subscription plans: ' . $e->getMessage());
            }
        }

        // Write the sitemap to a file
        $sitemap->writeToFile(public_path('sitemap.xml'));
        
        $this->info('Sitemap generated successfully!');
    }
}