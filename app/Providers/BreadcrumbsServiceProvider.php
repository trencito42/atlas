<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

class BreadcrumbsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(Request $request): void
    {
        View::composer('*', function ($view) use ($request) {
            $routeName = Route::currentRouteName();
            
            if (!$routeName) {
                return;
            }
            
            $breadcrumbs = $this->getBreadcrumbs($routeName, $request);
            
            if (!empty($breadcrumbs)) {
                $view->with('breadcrumbs', $breadcrumbs);
            }
        });
    }
    
    /**
     * Get the breadcrumbs for the current route.
     */
    protected function getBreadcrumbs(string $routeName, Request $request): array
    {
        $breadcrumbs = [];
        
        // Define breadcrumbs for each route
        switch ($routeName) {
            case 'forums.index':
                $breadcrumbs[] = [
                    'label' => 'Forums',
                    'url' => route('forums.index')
                ];
                break;
                
            case 'forums.show':
                $forum = $request->route('forum');
                $breadcrumbs[] = [
                    'label' => 'Forums',
                    'url' => route('forums.index')
                ];
                $breadcrumbs[] = [
                    'label' => $forum->name,
                    'url' => route('forums.show', $forum)
                ];
                break;
                
            case 'topics.show':
                $topic = $request->route('topic');
                
                // Handle case where topic is not found or is a string ID
                if (!is_object($topic) || !method_exists($topic, 'forum')) {
                    $breadcrumbs[] = [
                        'label' => 'Forums',
                        'url' => route('forums.index')
                    ];
                    $breadcrumbs[] = [
                        'label' => 'Topic Not Found',
                        'url' => null
                    ];
                    break;
                }
                
                $forum = $topic->forum;
                if (!$forum) {
                    $breadcrumbs[] = [
                        'label' => 'Forums',
                        'url' => route('forums.index')
                    ];
                    $breadcrumbs[] = [
                        'label' => $topic->title ?? 'Unknown Topic',
                        'url' => null
                    ];
                    break;
                }
                
                $breadcrumbs[] = [
                    'label' => 'Forums',
                    'url' => route('forums.index')
                ];
                $breadcrumbs[] = [
                    'label' => $forum->name,
                    'url' => route('forums.show', $forum)
                ];
                $breadcrumbs[] = [
                    'label' => $topic->title,
                    'url' => route('topics.show', $topic)
                ];
                break;
                
            case 'servers.index':
                $breadcrumbs[] = [
                    'label' => 'Servers',
                    'url' => route('servers.index')
                ];
                break;
                
            case 'servers.show':
                $server = $request->route('server');
                
                // Handle case where server is a string ID or not found
                if (!is_object($server) || !method_exists($server, 'getAttribute')) {
                    $breadcrumbs[] = [
                        'label' => 'Servers',
                        'url' => route('servers.index')
                    ];
                    $breadcrumbs[] = [
                        'label' => 'Server',
                        'url' => null
                    ];
                    break;
                }
                
                $breadcrumbs[] = [
                    'label' => 'Servers',
                    'url' => route('servers.index')
                ];
                $breadcrumbs[] = [
                    'label' => $server->name,
                    'url' => route('servers.show', $server)
                ];
                break;
                
            case 'subscriptions.plans':
                $breadcrumbs[] = [
                    'label' => 'Premium Plans',
                    'url' => route('subscriptions.plans')
                ];
                break;
                
            case 'subscriptions.plan':
                $plan = $request->route('plan');
                $breadcrumbs[] = [
                    'label' => 'Premium Plans',
                    'url' => route('subscriptions.plans')
                ];
                $breadcrumbs[] = [
                    'label' => $plan->name,
                    'url' => ''
                ];
                break;
                
            case 'subscriptions.checkout':
                $plan = $request->route('plan');
                $breadcrumbs[] = [
                    'label' => 'Premium Plans',
                    'url' => route('subscriptions.plans')
                ];
                $breadcrumbs[] = [
                    'label' => $plan->name,
                    'url' => route('subscriptions.show', $plan)
                ];
                $breadcrumbs[] = [
                    'label' => 'Checkout',
                    'url' => ''
                ];
                break;
                
            case 'leaderboard':
                $breadcrumbs[] = [
                    'label' => 'Leaderboard',
                    'url' => route('leaderboard')
                ];
                break;
                
            case 'profile.show':
                $user = $request->route('user');
                $breadcrumbs[] = [
                    'label' => $user->name . '\'s Profile',
                    'url' => route('profile.show', $user)
                ];
                break;
                
            case 'topics.create':
                $forum = $request->route('forum');
                if ($forum && is_object($forum)) {
                    $breadcrumbs[] = [
                        'label' => 'Forums',
                        'url' => route('forums.index')
                    ];
                    $breadcrumbs[] = [
                        'label' => $forum->name,
                        'url' => route('forums.show', $forum)
                    ];
                    $breadcrumbs[] = [
                        'label' => 'New Topic',
                        'url' => null
                    ];
                } else {
                    $breadcrumbs[] = [
                        'label' => 'Forums',
                        'url' => route('forums.index')
                    ];
                    $breadcrumbs[] = [
                        'label' => 'New Topic',
                        'url' => null
                    ];
                }
                break;
                
            // Add more routes as needed
        }
        
        return $breadcrumbs;
    }
}