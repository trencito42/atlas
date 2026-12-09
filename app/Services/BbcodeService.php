<?php
namespace App\Services;

use JBBCode\Parser;
use JBBCode\DefaultCodeDefinitionSet;
use JBBCode\CodeDefinitionBuilder;

class BbcodeService
{
    public static function parse($text)
    {
        // [hr] support
        $text = preg_replace('/\[hr\]/i', '<hr class="bb-hr my-4 border-zinc-700">', $text);
        // Normalize line endings
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Preserve newlines outside [code] by replacing with a unique sentinel
        $sentinel = '__ATLAS_NL__';
        $bbCodeBlocks = [];
        $text = preg_replace_callback('/\[code\][\s\S]*?\[\/code\]/i', function($m) use (&$bbCodeBlocks){
            $key = '__CODEBLOCK_' . count($bbCodeBlocks) . '__';
            $bbCodeBlocks[$key] = $m[0];
            return $key;
        }, $text);
        $text = str_replace("\n", $sentinel, $text);
        foreach ($bbCodeBlocks as $k => $v) { $text = str_replace($k, $v, $text); }

        // Normalize protocol-relative URLs inside [url] tags to https:// to ensure proper rendering
        $text = preg_replace('/\[url=(\/\/[^\]]+)\]/i', '[url=https:$1]', $text);
        $text = preg_replace('/\[url\](\/\/.+?)\[\/url\]/i', '[url]https:$1[/url]', $text);

        // Sanitize/normalize [size] and [color] options before parsing
        $text = preg_replace_callback('/\[size=([^\]]+)\]/i', function ($m) {
            $n = (int) preg_replace('/[^0-9]/', '', $m[1] ?? '');
            $n = max(8, min(72, $n));
            return "[size={$n}]";
        }, $text);
        $text = preg_replace_callback('/\[color=([^\]]+)\]/i', function ($m) {
            $c = trim($m[1] ?? '');
            if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $c)) {
                return "[color={$c}]";
            }
            // Fallback to a safe default if invalid
            return '[color=#00ff00]';
        }, $text);

        // Robust [list] parsing (supports [list], [list=1], [list=a]) with [*] items
        $text = preg_replace_callback('/\[list(=([^\]]+))?\](.*?)\[\/list\]/is', function($m){
            $opt = strtolower(trim($m[2] ?? ''));
            $inner = trim($m[3] ?? '');
            // Normalize [*] to splitter; allow both with/without preceding newline/space
            $parts = preg_split('/\s*\[\*\]\s*/', $inner);
            // Remove any leading text before first [*]
            if (count($parts) > 0) array_shift($parts);
            $items = array_filter(array_map(function($it){ return trim($it); }, $parts), function($it){ return $it !== ''; });
            if (empty($items)) return '';
            $isOrdered = in_array($opt, ['1','i','a']);
            $typeAttr = '';
            if ($opt === '1') $typeAttr = ' type="1"';
            elseif ($opt === 'i') $typeAttr = ' type="i"';
            elseif ($opt === 'a') $typeAttr = ' type="a"';
            $tag = $isOrdered ? 'ol' : 'ul';
            $lis = array_map(function($li){ return '<li>'.htmlspecialchars($li, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8').'</li>'; }, $items);
            return '<'.$tag.$typeAttr.' class="bb-list">'.implode('', $lis).'</'.$tag.'>';
        }, $text);

        // Convert any remaining [*] to <li> when user forgot [list]
        $text = preg_replace('/\s*\[\*\]\s*/', '<li>', $text);

        $parser = new Parser();
        $parser->addCodeDefinitionSet(new DefaultCodeDefinitionSet());

        // Enhanced tags
        // [quote]...[/quote] modern, UTF-8 safe, with icon
        $quote = (new CodeDefinitionBuilder('quote', '<blockquote class="bb-quote border border-zinc-700 bg-zinc-900/50 rounded-xl p-4 my-4">'
            .'<div class="flex items-start gap-3">'
            .'<span class="material-icons text-emerald-400 text-xl flex-shrink-0 mt-0.5">format_quote</span>'
            .'<div class="text-zinc-300 whitespace-pre-line flex-1">{param}</div>'
            .'</div>'
            .'</blockquote>'))
            ->build();
        $parser->addCodeDefinition($quote);
        // [quote=Author]...[/quote] modern, with icon
        $quoteBy = (new CodeDefinitionBuilder('quote', '<blockquote class="bb-quote border border-zinc-700 bg-zinc-900/50 rounded-xl p-4 my-4">'
            .'<div class="flex items-start gap-3">'
            .'<span class="material-icons text-emerald-400 text-xl flex-shrink-0 mt-0.5">format_quote</span>'
            .'<div class="flex-1">'
            .'<div class="text-emerald-400 text-sm font-medium mb-2 flex items-center">'
            .'<span class="material-icons text-sm mr-1">person</span>{option} said:'
            .'</div>'
            .'<div class="text-zinc-300 whitespace-pre-line">{param}</div>'
            .'</div></div>'
            .'</blockquote>'))
            ->setUseOption(true)
            ->build();
        $parser->addCodeDefinition($quoteBy);

        // [code]...[/code] – do not parse inner BBCode, render as preformatted text
        $code = (new CodeDefinitionBuilder('code', '<pre class="bb-code"><code>{param}</code></pre>'))
            ->setParseContent(false)
            ->build();
        $parser->addCodeDefinition($code);

        // [s]...[/s]
        $strike = (new CodeDefinitionBuilder('s', '<s>{param}</s>'))->build();
        $parser->addCodeDefinition($strike);

        // [spoiler]...[/spoiler]
        $spoiler = (new CodeDefinitionBuilder('spoiler', '<details class="bb-spoiler"><summary>Spoiler</summary><div class="bb-spoiler-body">{param}</div></details>'))->build();
        $parser->addCodeDefinition($spoiler);

        // [color=#hex]...[/color]
        $color = (new CodeDefinitionBuilder('color', '<span style="color:{option}">{param}</span>'))
            ->setUseOption(true)
            ->build();
        $parser->addCodeDefinition($color);

        // [size=18]...[/size] (px)
        $size = (new CodeDefinitionBuilder('size', '<span style="font-size:{option}px">{param}</span>'))
            ->setUseOption(true)
            ->build();
        $parser->addCodeDefinition($size);

        $parser->parse($text);
        $html = $parser->getAsHtml();

        // Process URLs for rich content (images, YouTube, etc.)
        $html = self::processUrls($html);

        // Ensure UTF-8 encoding for quote content (replace only inside quote blocks)
        $html = preg_replace_callback(
            '/(<blockquote[^>]*>)(.*?)(<\/blockquote>)/is',
            function($m) {
                // Only encode the inner content, not the blockquote tag
                return $m[1] . htmlspecialchars_decode($m[2], ENT_QUOTES) . $m[3];
            },
            $html
        );

        // Replace sentinel with <br>, code blocks were never given the sentinel
        $html = str_replace($sentinel, '<br>', $html);
        return $html;
    }

    public static function processUrls($html)
    {
        // Don't process URLs that are already inside HTML tags or BBCode
        $html = preg_replace_callback('/(https?:\/\/[^\s<>"]+)/i', function($matches) {
            $url = $matches[1];
            
            // Check if URL is already inside an HTML tag
            if (preg_match('/<[^>]+$/', $matches[0])) {
                return $url; // Don't process if it's part of an HTML tag
            }
            
            // Check if it's an image
            if (preg_match('/\.(jpg|jpeg|png|gif|webp|bmp|svg)(\?.*)?$/i', $url)) {
                return self::createImageEmbed($url);
            }
            
            // Check if it's YouTube
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $videoMatches)) {
                return self::createYouTubeEmbed($url, $videoMatches[1]);
            }
            
            // Check if it's Twitter/X
            if (preg_match('/(?:twitter\.com|x\.com)\/\w+\/status\/(\d+)/i', $url, $twitterMatches)) {
                return self::createTwitterEmbed($url);
            }
            
            // Check if it's an internal link (topics, forums, servers, profiles, etc.)
            if (strpos($url, request()->getSchemeAndHttpHost()) !== false && 
                (strpos($url, '/topics/') !== false || strpos($url, '/forums/') !== false || 
                 strpos($url, '/servers/') !== false || strpos($url, '/profile/') !== false ||
                 preg_match('#/(servers|forums)\/?$#', $url) || $url === request()->getSchemeAndHttpHost() . '/')) {
                return self::createForumPreview($url);
            }
            
            // Return as regular link if no special processing needed
            return self::createDefaultLink($url);
        }, $html);
        
        return $html;
    }
    
    private static function createImageEmbed($url)
    {
        return sprintf(
            '<div class="mt-3 mb-3">
                <a href="%s" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-sm block mb-2">%s</a>
                <img src="%s" alt="Image" class="max-w-full max-h-96 rounded-lg border border-zinc-600 cursor-pointer hover:opacity-80 transition-opacity" onclick="window.open(\'%s\', \'_blank\')" loading="lazy" onerror="this.style.display=\'none\'; this.parentNode.innerHTML=\'<span class=\\\'text-red-400 text-sm\\\'>Failed to load image</span>\'">
            </div>',
            htmlspecialchars($url), 
            htmlspecialchars(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url), 
            htmlspecialchars($url), 
            htmlspecialchars($url)
        );
    }
    
    private static function createYouTubeEmbed($url, $videoId)
    {
        return sprintf(
            '<div class="mt-3 mb-3">
                <a href="%s" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-sm block mb-2">%s</a>
                <div class="relative bg-zinc-800 rounded-lg border border-zinc-600 overflow-hidden max-w-md">
                    <img src="https://img.youtube.com/vi/%s/mqdefault.jpg" alt="YouTube Video" class="w-full h-48 object-cover cursor-pointer hover:opacity-80 transition-opacity" onclick="window.open(\'%s\', \'_blank\')">
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="bg-red-600 rounded-full w-16 h-16 flex items-center justify-center cursor-pointer hover:bg-red-700 transition-colors" onclick="window.open(\'%s\', \'_blank\')">
                            <i class="material-icons text-white text-2xl">play_arrow</i>
                        </div>
                    </div>
                </div>
            </div>',
            htmlspecialchars($url), 
            htmlspecialchars(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url), 
            htmlspecialchars($videoId), 
            htmlspecialchars($url), 
            htmlspecialchars($url)
        );
    }
    
    private static function createTwitterEmbed($url)
    {
        return sprintf(
            '<div class="mt-3 mb-3">
                <a href="%s" target="_blank" class="text-blue-400 hover:text-blue-300 underline text-sm block mb-2">%s</a>
                <div class="bg-zinc-800 rounded-lg border border-zinc-600 p-4 max-w-md">
                    <div class="flex items-center mb-2">
                        <i class="fab fa-twitter text-blue-400 mr-2"></i>
                        <span class="text-white font-medium">Twitter Post</span>
                    </div>
                    <p class="text-zinc-300 text-sm">Click to view on Twitter/X</p>
                </div>
            </div>',
            htmlspecialchars($url), 
            htmlspecialchars(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url)
        );
    }

    private static function createForumPreview($url)
    {
        static $previewCache = [];
        if (isset($previewCache[$url])) return $previewCache[$url];

        $host = parse_url($url, PHP_URL_HOST);
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $fragment = parse_url($url, PHP_URL_FRAGMENT);
        $isInternal = !$host || $host === request()->getHost();
        $html = null;

        if ($isInternal) {
            try {
                // /topics/{id}
                if (preg_match('#^/topics/(\d+)$#', rtrim($path,'/'), $m)) {
                    $topicId = (int)$m[1];
                    $topic = \App\Models\Topic::select('id','title','forum_id','user_id')
                        ->with('forum')
                        ->find($topicId);
                    if ($topic) {
                        if (auth()->guest() || (auth()->check() && !\Illuminate\Support\Facades\Gate::denies('access-forum', $topic->forum))) {
                            // Post anchor?
                            $excerpt = '';
                            if ($fragment && preg_match('#^post-(\d+)$#',$fragment,$pm)) {
                                $post = \App\Models\Post::select('id','content','user_id','topic_id')
                                    ->with('user')
                                    ->where('topic_id',$topic->id)
                                    ->find($pm[1]);
                                if ($post && $post->topic_id === $topic->id) {
                                    $excerpt = self::trimExcerpt($post->content, 120);
                                    $html = '<div class="bb-forum-link inline-block max-w-full align-middle">'
                                        .'<a href="'.e($url).'" class="text-emerald-400 hover:text-emerald-300 font-medium underline">'.e(self::trimExcerpt($topic->title,80)).'</a>'
                                        .'<span class="text-zinc-500 text-xs ml-2">#post-'.$post->id.'</span>'
                                        .($excerpt ? '<div class="text-xs text-zinc-400 mt-1 line-clamp-2">'.e($excerpt).'</div>' : '')
                                        .'</div>';
                                }
                            }
                            if (!$html) {
                                $html = '<a href="'.e($url).'" class="text-emerald-400 hover:text-emerald-300 font-medium underline">'
                                    .e(self::trimExcerpt($topic->title, 80)).'</a>';
                            }
                        }
                    }
                }
                // /servers/{id}
                elseif (preg_match('#^/servers/(\d+)$#', rtrim($path,'/'), $m)) {
                    $serverId = (int)$m[1];
                    $server = \App\Models\Server::with('latestStat')->find($serverId);
                    if ($server) {
                        $stat = $server->latestStat;
                        $isOnline = $stat && $stat->is_online;
                        $players = $stat ? $stat->players : 0;
                        $maxPlayers = $stat ? $stat->max_players : 0;
                        $currentMap = $stat && $stat->map ? $stat->map : null;
                        
                        $statusIcon = $isOnline ? 
                            '<i class="material-icons text-green-400 !text-xs">radio_button_checked</i>' : 
                            '<i class="material-icons text-red-400 !text-xs">radio_button_unchecked</i>';
                        
                        $playerInfo = " <i class=\"material-icons text-zinc-400 !text-xs\">people</i> {$players}/{$maxPlayers}";
                        $mapInfo = $currentMap ? " <i class=\"material-icons text-zinc-400 !text-xs\">map</i> {$currentMap}" : '';
                        $gameInfo = $server->game_type ? " <i class=\"material-icons text-zinc-400 !text-xs\">sports_esports</i> " . strtoupper($server->game_type) : '';
                        
                        $html = '<div class="bb-server-link inline-block max-w-xs my-3">'
                            .'<a href="'.e($url).'" class="block bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4 hover:border-emerald-500/50 transition-all duration-300 group">'
                                .'<div class="flex items-center gap-3 mb-3">'
                                    .'<div class="w-10 h-10 bg-zinc-800 rounded-xl flex items-center justify-center group-hover:bg-emerald-500/20 transition-colors">'
                                        .'<span class="material-icons text-zinc-400 group-hover:text-emerald-400 transition-colors">computer</span>'
                                    .'</div>'
                                    .'<div class="flex-1 min-w-0">'
                                        .'<div class="font-semibold text-white text-sm truncate group-hover:text-emerald-400 transition-colors">'.e($server->name).'</div>'
                                        .'<div class="flex items-center gap-1 mt-0.5">'
                                            .'<div class="w-2 h-2 '.($isOnline ? 'bg-emerald-400 animate-pulse' : 'bg-red-400').' rounded-full"></div>'
                                            .'<span class="text-zinc-400 text-xs">'.($isOnline ? 'Online' : 'Offline').'</span>'
                                        .'</div>'
                                    .'</div>'
                                .'</div>'
                                .'<div class="space-y-2">'
                                    .'<div class="flex items-center justify-between text-xs">'
                                        .'<span class="text-zinc-500">Players</span>'
                                        .'<span class="text-zinc-300 font-medium">'.$players.'/'.$maxPlayers.'</span>'
                                    .'</div>'
                                    .($currentMap ? 
                                        '<div class="flex items-center justify-between text-xs">'
                                            .'<span class="text-zinc-500">Map</span>'
                                            .'<span class="text-zinc-300 font-medium truncate ml-2">'.e($currentMap).'</span>'
                                        .'</div>'
                                        : '')
                                    .($server->game_type ?
                                        '<div class="flex items-center justify-between text-xs">'
                                            .'<span class="text-zinc-500">Type</span>'
                                            .'<span class="text-zinc-300 font-medium">'.e(strtoupper($server->game_type)).'</span>'
                                        .'</div>'
                                        : '')
                                .'</div>'
                            .'</a>'
                        .'</div>';
                    }
                }
                // /forums/{id}
                elseif (preg_match('#^/forums/(\d+)$#', rtrim($path,'/'), $m)) {
                    $forumId = (int)$m[1];
                    $forum = \App\Models\Forum::select('id','name','description')
                        ->find($forumId);
                    if ($forum) {
                        if (auth()->guest() || (auth()->check() && !\Illuminate\Support\Facades\Gate::denies('access-forum', $forum))) {
                            $html = '<div class="bb-forum-link inline-block max-w-full align-middle">'
                                .'<a href="'.e($url).'" class="text-emerald-400 hover:text-emerald-300 font-medium underline flex items-center gap-1">'
                                .'<i class="material-icons !text-sm">folder</i> '.e($forum->name).'</a>'
                                .($forum->description ? '<div class="text-xs text-zinc-400 mt-1 line-clamp-1">'.e(self::trimExcerpt($forum->description, 100)).'</div>' : '')
                                .'</div>';
                        }
                    }
                }
                // /profile/{username}
                elseif (preg_match('#^/profile/([^/]+)$#', rtrim($path,'/'), $m)) {
                    try {
                        $username = urldecode($m[1]);
                        $user = \App\Models\User::select('id','name','bio','steam_id','steam_username','minecraft_uuid','minecraft_username','avatar','steam_avatar')
                            ->where('name', $username)
                            ->first();
                        if ($user) {
                            $html = self::createProfileCard($url, $user);
                        }
                    } catch (\Throwable $e) {
                        // Log error and fallback to default link
                        \Log::error('BBCode profile card error: ' . $e->getMessage(), ['url' => $url, 'username' => $username ?? 'unknown']);
                    }
                }
                // Generic internal pages
                elseif (preg_match('#^/(servers|forums)/?$#', rtrim($path,'/'))) {
                    $pageType = trim($path, '/');
                    $icon = $pageType === 'servers' ? 'computer' : 'folder';
                    $title = $pageType === 'servers' ? 'Game Servers' : 'Forums';
                    $html = '<a href="'.e($url).'" class="text-cyan-400 hover:text-cyan-300 font-medium underline flex items-center gap-1">'
                        .'<i class="material-icons !text-sm">'.$icon.'</i> '.$title.'</a>';
                }
                // Homepage
                elseif (preg_match('#^/?$#', rtrim($path,'/'))) {
                    $html = '<a href="'.e($url).'" class="text-cyan-400 hover:text-cyan-300 font-medium underline flex items-center gap-1">'
                        .'<i class="material-icons !text-sm">home</i> '.e(config('product.community.name')).'</a>';
                }
            } catch (\Throwable $e) {
                // Fail silently and fallback below
            }
        }

        if (!$html) {
            $html = sprintf(
                '<a href="%s" class="text-emerald-400 hover:text-emerald-300 underline font-medium" title="%s">%s</a>',
                htmlspecialchars($url), 
                htmlspecialchars($url), 
                htmlspecialchars(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url)
            );
        }

        return $previewCache[$url] = $html;
    }
    
    private static function createDefaultLink($url)
    {
        return sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:text-blue-300 underline break-all" title="%s">%s</a>',
            htmlspecialchars($url), 
            htmlspecialchars($url), 
            htmlspecialchars(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url)
        );
    }

    public static function toPlainText($text)
    {
        // Remove BBCode tags but keep content
        $text = preg_replace('/\[([^\]]+)\]/', '', $text);
        // Clean up extra whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        return trim($text);
    }

    private static function trimExcerpt(string $text, int $limit = 140): string
    {
        $plain = strip_tags($text);
        $plain = preg_replace('/\s+/', ' ', $plain);
        return \Illuminate\Support\Str::limit(trim($plain), $limit);
    }

    private static function createProfileCard($url, $user)
    {
        $avatarUrl = $user->steam_avatar ?? $user->avatar ?? '/images/default-avatar.png';
        $displayName = $user->steam_username ?? $user->name;
        
        // Build integration badges
        $integrationBadges = '';
        $connectedAccounts = 0;
        
        if ($user->steam_id) {
            $integrationBadges .= '<div class="flex items-center gap-1 px-2 py-1 bg-blue-500/20 border border-blue-500/30 rounded-md">'
                .'<i class="fab fa-steam text-blue-400 !text-xs"></i>'
                .'<span class="text-blue-400 text-xs font-medium">Steam</span>'
                .'</div>';
            $connectedAccounts++;
        }
        
        if ($user->minecraft_uuid) {
            $integrationBadges .= '<div class="flex items-center gap-1 px-2 py-1 bg-green-500/20 border border-green-500/30 rounded-md">'
                .'<i class="material-icons text-green-400 !text-xs">sports_esports</i>'
                .'<span class="text-green-400 text-xs font-medium">Minecraft</span>'
                .'</div>';
            $connectedAccounts++;
        }
        
        $bio = $user->bio ? self::trimExcerpt($user->bio, 80) : '';
        
        return '<div class="bb-profile-card inline-block max-w-sm my-3">'
            .'<a href="'.e($url).'" class="block bg-zinc-900/50 border border-zinc-800 rounded-2xl p-4 hover:border-purple-500/50 transition-all duration-300 group">'
                .'<div class="flex items-center gap-3 mb-3">'
                    .'<img src="'.e($avatarUrl).'" alt="'.e($user->name).'" class="w-12 h-12 rounded-xl border-2 border-zinc-700 group-hover:border-purple-400 transition-colors">'
                    .'<div class="flex-1 min-w-0">'
                        .'<div class="font-semibold text-white text-sm truncate group-hover:text-purple-400 transition-colors">'.e($displayName).'</div>'
                        .'<div class="text-zinc-400 text-xs truncate">@'.e($user->name).'</div>'
                    .'</div>'
                .'</div>'
                .($bio ? '<p class="text-zinc-400 text-xs mb-3 line-clamp-2">'.e($bio).'</p>' : '')
                .($integrationBadges ? 
                    '<div class="flex flex-wrap gap-1 mb-2">'.$integrationBadges.'</div>'
                    : '')
                .'<div class="flex items-center justify-between text-xs">'
                    .'<span class="text-zinc-500">Connected Services</span>'
                    .'<span class="text-zinc-300 font-medium">'.$connectedAccounts.'</span>'
                .'</div>'
            .'</a>'
        .'</div>';
    }
}
