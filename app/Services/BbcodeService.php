<?php
namespace App\Services;

use Illuminate\Support\Str;
use JBBCode\CodeDefinitionBuilder;
use JBBCode\DefaultCodeDefinitionSet;
use JBBCode\Parser;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Renders user-written BBCode to HTML.
 *
 * Security model:
 *  1. Everything the user typed is HTML-escaped first; BBCode is the only markup a user can produce.
 *  2. Automatic links and embeds are only created in text, never inside tags or existing links,
 *     and never use inline JavaScript.
 *  3. The final HTML passes an allow-list sanitizer as a second line of defence.
 */
class BbcodeService
{
    private static ?HtmlSanitizer $sanitizer = null;

    public static function parse($text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);

        // 1. User input is text. Escape it before any markup is generated.
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // [hr] support
        $text = preg_replace('/\[hr\]/i', '<hr class="bb-hr">', $text);

        // Preserve newlines outside [code] by replacing with a unique sentinel
        $sentinel = '__ATLAS_NL__';
        $bbCodeBlocks = [];
        $text = preg_replace_callback('/\[code\][\s\S]*?\[\/code\]/i', function ($m) use (&$bbCodeBlocks) {
            $key = '__CODEBLOCK_' . count($bbCodeBlocks) . '__';
            $bbCodeBlocks[$key] = $m[0];
            return $key;
        }, $text);
        $text = str_replace("\n", $sentinel, $text);
        foreach ($bbCodeBlocks as $k => $v) {
            $text = str_replace($k, $v, $text);
        }

        // Normalize protocol-relative URLs inside [url] tags to https://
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
            return '[color=#22c55e]';
        }, $text);

        // [list], [list=1], [list=a], [list=i] with [*] items (item text is already escaped)
        $text = preg_replace_callback('/\[list(=([^\]]+))?\](.*?)\[\/list\]/is', function ($m) {
            $opt = strtolower(trim($m[2] ?? ''));
            $parts = preg_split('/\s*\[\*\]\s*/', trim($m[3] ?? ''));
            if (count($parts) > 0) {
                array_shift($parts);
            }
            $items = array_filter(array_map('trim', $parts), fn ($it) => $it !== '');
            if (empty($items)) {
                return '';
            }
            $typeAttr = in_array($opt, ['1', 'i', 'a'], true) ? ' type="' . $opt . '"' : '';
            $tag = $typeAttr ? 'ol' : 'ul';
            return '<' . $tag . $typeAttr . ' class="bb-list"><li>' . implode('</li><li>', $items) . '</li></' . $tag . '>';
        }, $text);

        $parser = new Parser();
        $parser->addCodeDefinitionSet(new DefaultCodeDefinitionSet());

        $parser->addCodeDefinition((new CodeDefinitionBuilder('quote',
            '<blockquote class="bb-quote"><div class="bb-quote-body">{param}</div></blockquote>'))->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('quote',
            '<blockquote class="bb-quote"><div class="bb-quote-author">{option} said:</div><div class="bb-quote-body">{param}</div></blockquote>'))
            ->setUseOption(true)->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('code', '<pre class="bb-code"><code>{param}</code></pre>'))
            ->setParseContent(false)->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('s', '<s>{param}</s>'))->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('spoiler',
            '<details class="bb-spoiler"><summary>Spoiler</summary><div class="bb-spoiler-body">{param}</div></details>'))->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('color', '<span style="color:{option}">{param}</span>'))
            ->setUseOption(true)->build());
        $parser->addCodeDefinition((new CodeDefinitionBuilder('size', '<span style="font-size:{option}px">{param}</span>'))
            ->setUseOption(true)->build());

        $parser->parse($text);
        $html = $parser->getAsHtml();

        // 2. Rich links and embeds, in text only
        $html = self::processUrls($html);

        $html = str_replace($sentinel, '<br>', $html);

        // 3. Allow-list sanitizer
        return self::sanitizer()->sanitize($html);
    }

    /** Plain-text excerpt, safe to print escaped with {{ }}. */
    public static function excerpt($text, int $limit = 140): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', self::toPlainText((string) $text))), $limit);
    }

    public static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig())
            ->allowSafeElements()
            ->allowElement('details', ['class', 'open'])
            ->allowElement('summary', ['class'])
            ->allowElement('span', ['class', 'style'])
            ->allowElement('div', ['class'])
            ->allowElement('a', ['href', 'title', 'class', 'target', 'rel'])
            ->allowElement('img', ['src', 'alt', 'class', 'loading', 'width', 'height'])
            ->allowElement('i', ['class'])
            ->allowElement('ol', ['type', 'class'])
            ->allowAttribute('class', '*')
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowMediaSchemes(['http', 'https'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->withMaxInputLength(1_000_000);

        return self::$sanitizer = new HtmlSanitizer($config);
    }

    /**
     * Turns bare URLs in text into links or embeds. Text inside tags, links, and code blocks is left alone.
     */
    public static function processUrls($html): string
    {
        $parts = preg_split('/(<[^>]*>)/', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $inLink = 0;
        $inCode = 0;
        foreach ($parts as $i => $part) {
            if ($part === '' ) {
                continue;
            }
            if ($part[0] === '<') {
                if (preg_match('#^<a[\s>]#i', $part)) $inLink++;
                elseif (preg_match('#^</a>#i', $part)) $inLink = max(0, $inLink - 1);
                elseif (preg_match('#^<(pre|code)[\s>]#i', $part)) $inCode++;
                elseif (preg_match('#^</(pre|code)>#i', $part)) $inCode = max(0, $inCode - 1);
                continue;
            }
            if ($inLink || $inCode) {
                continue;
            }
            // Text is HTML-escaped here; stop a URL at whitespace or an escaped quote/bracket.
            $parts[$i] = preg_replace_callback('/https?:\/\/(?:(?!&(?:quot|#0?39|lt|gt);)[^\s<>])+/i', function ($m) {
                $url = html_entity_decode($m[0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $trail = '';
                if (preg_match('/[.,;:!?)]+$/', $url, $t)) {
                    $trail = $t[0];
                    $url = substr($url, 0, -strlen($trail));
                }
                if (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
                    return $m[0];
                }
                return self::renderUrl($url) . e($trail);
            }, $part);
        }

        return implode('', $parts);
    }

    private static function renderUrl(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (preg_match('/\.(jpe?g|png|gif|webp|avif)$/i', $path)) {
            return self::createImageEmbed($url);
        }
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([A-Za-z0-9_-]{11})/i', $url, $video)) {
            return self::createYouTubeEmbed($url, $video[1]);
        }
        if (preg_match('/^https?:\/\/(?:www\.)?(?:twitter\.com|x\.com)\/\w+\/status\/\d+/i', $url)) {
            return self::createTwitterEmbed($url);
        }
        $base = request()->getSchemeAndHttpHost();
        if (str_starts_with($url, $base . '/')) {
            return self::createForumPreview($url);
        }
        return self::createDefaultLink($url);
    }

    private static function label(string $url): string
    {
        return e(strlen($url) > 60 ? substr($url, 0, 57) . '...' : $url);
    }

    private static function createImageEmbed(string $url): string
    {
        return '<a href="' . e($url) . '" class="bb-image" target="_blank" rel="noopener noreferrer nofollow">'
            . '<img src="' . e($url) . '" alt="" loading="lazy"></a>';
    }

    private static function createYouTubeEmbed(string $url, string $videoId): string
    {
        return '<a href="' . e($url) . '" class="bb-video" target="_blank" rel="noopener noreferrer nofollow">'
            . '<img src="https://img.youtube.com/vi/' . e($videoId) . '/mqdefault.jpg" alt="YouTube video" loading="lazy">'
            . '<span class="bb-video-label">' . self::label($url) . '</span></a>';
    }

    private static function createTwitterEmbed(string $url): string
    {
        return '<a href="' . e($url) . '" class="bb-embed-link" target="_blank" rel="noopener noreferrer nofollow">'
            . '<span class="bb-embed-title">Post on X / Twitter</span><span class="bb-embed-url">' . self::label($url) . '</span></a>';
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
