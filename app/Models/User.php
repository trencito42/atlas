<?php

namespace App\Models;

use App\Notifications\LevelUnlocked;
use App\Notifications\SubscriptionActivated;
use App\Notifications\SubscriptionCancelled;
use App\Platform\Permissions\PermissionResolver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    /**
     * Check if the username is allowed (not spammy/dangerous).
     */
    public function isNameAllowed(): bool
    {
        // Must match registration regex
        if (! preg_match('/^[A-Za-z0-9_\-\. ]+$/', $this->name)) {
            return false;
        }
        // Use \/ for forward slash and \\ for backslash in the pattern
        if (preg_match('/(http|www|\.com|\.net|\.ru|\.xyz|\.info|@|\*|gift|grab|free|promo|motorola|promocion|index\.php|\/|\\\\)/i', $this->name)) {
            return false;
        }

        return true;
    }

    /**
     * Scope to find users with dangerous/spammy usernames.
     */
    public function scopeSpammyName($query)
    {
        return $query->where(function ($q) {
            $q->whereRaw("name REGEXP '[^A-Za-z0-9_\-\. ]'")
                ->orWhereRaw("name REGEXP 'http|www|\\.com|\\.net|\\.ru|\\.xyz|\\.info|@|\\*|gift|grab|free|promo|motorola|promocion|index\\.php|/|\\\\'");
        });
    }

    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles; // keep backward-compatibility with existing roles

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'avatar',
        'cover_image',
        'bio',
        'last_seen',
        'steam_id',
        'steam_avatar',
        'steam_username',
        'steam_profile_url',
        'prefer_custom_avatar',
        'minecraft_uuid',
        'minecraft_username',
        'minecraft_linked_at',
        // Appearance (kept)
        'theme_preference',
        // Notification preferences
        'notify_topic_replies',
        'notify_private_messages',
        'notify_status_replies',
        'notify_status_likes',
        'notify_mentions',
        'notify_achievements',
        'notify_badges',
        'notify_announcements',
        'notify_server_updates',
        'notify_moderation',
        'favorite_achievement_id',
        'favorite_badge_id',
        'member_title',
        'level_id',
        'total_xp',
        'last_login_date',
        'individual_xp_multiplier',
        'individual_xp_multiplier_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'prefer_custom_avatar' => 'boolean',
        'last_seen' => 'datetime',
        'notify_topic_replies' => 'boolean',
        'notify_private_messages' => 'boolean',
        'notify_status_replies' => 'boolean',
        'notify_status_likes' => 'boolean',
        'notify_mentions' => 'boolean',
        'notify_achievements' => 'boolean',
        'notify_badges' => 'boolean',
        'notify_announcements' => 'boolean',
        'notify_server_updates' => 'boolean',
        'notify_moderation' => 'boolean',
        'site_banned_at' => 'datetime',
        'site_banned_until' => 'datetime',
        'user_permissions' => 'array',
        'base_xp' => 'float',
        'total_xp' => 'float',
        'individual_xp_multiplier' => 'float',
        'individual_xp_multiplier_expires_at' => 'datetime',
        'feed_show_posts' => 'boolean',
        'feed_show_topics' => 'boolean',
        'feed_show_statuses' => 'boolean',
        'minecraft_linked_at' => 'datetime',
    ];

    /**
     * Cosmetics owned by the user
     */
    public function cosmetics(): BelongsToMany
    {
        return $this->belongsToMany(Cosmetic::class, 'cosmetic_user')
            ->withPivot(['is_equipped'])
            ->withTimestamps();
    }

    /**
     * Return currently equipped cosmetic of a given type (e.g. avatar_frame)
     */
    public function equippedCosmetic(string $type): ?Cosmetic
    {
        return $this->cosmetics()->where('type', $type)->wherePivot('is_equipped', true)->first();
    }

    /**
     * Resolve an avatar frame style either from an equipped avatar_frame cosmetic (data.style)
     * or from the highest priority group that defines avatar_frame_style.
     * Returned value can be either a Tailwind/utility class list or a raw CSS declaration block.
     */
    public function getAvatarFrameStyleAttribute(): ?string
    {
        try {
            if ($cosmetic = $this->equippedCosmetic('avatar_frame')) {
                $data = $cosmetic->data ?? [];
                if (is_array($data) && ! empty($data['style'])) {
                    return $data['style'];
                }
            }
        } catch (\Throwable $e) { /* ignore cosmetic layer */
        }

        // Fallback: supporter / special group provided frame
        try {
            $groupStyle = $this->groups()
                ->whereNotNull('avatar_frame_style')
                ->orderByDesc('priority')
                ->value('avatar_frame_style');
            if ($groupStyle) {
                return $groupStyle;
            }
        } catch (\Throwable $e) { /* ignore */
        }

        return null;
    }

    /**
     * Determine if user belongs to a supporter group (group with is_supporter flag)
     */
    public function isSupporter(): bool
    {
        try {
            return $this->groups()->where('is_supporter', true)->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Aggregate XP multiplier from supporter groups and individual boosts (max multiplier wins)
     */
    public function xpMultiplier(): float
    {
        try {
            // Get group multiplier
            $groupMultiplier = (float) ($this->groups()->max('xp_multiplier') ?? 1.0);

            // Get individual multiplier (if active)
            $individualMultiplier = 1.0;
            if ($this->individual_xp_multiplier &&
                (! $this->individual_xp_multiplier_expires_at || $this->individual_xp_multiplier_expires_at->isFuture())) {
                $individualMultiplier = (float) $this->individual_xp_multiplier;
            }

            // Use the highest multiplier
            $finalMultiplier = max($groupMultiplier, $individualMultiplier);

            return $finalMultiplier > 0 ? $finalMultiplier : 1.0;
        } catch (\Throwable $e) {
            return 1.0;
        }
    }

    /**
     * Get the active XP multiplier source (group or individual)
     */
    public function getActiveXpMultiplierSource(): array
    {
        try {
            $groupMultiplier = (float) ($this->groups()->max('xp_multiplier') ?? 1.0);
            $individualMultiplier = 1.0;
            $individualActive = false;

            if ($this->individual_xp_multiplier &&
                (! $this->individual_xp_multiplier_expires_at || $this->individual_xp_multiplier_expires_at->isFuture())) {
                $individualMultiplier = (float) $this->individual_xp_multiplier;
                $individualActive = true;
            }

            if ($individualMultiplier > $groupMultiplier && $individualActive) {
                return [
                    'type' => 'individual',
                    'multiplier' => $individualMultiplier,
                    'reason' => $this->individual_xp_multiplier_reason,
                    'expires_at' => $this->individual_xp_multiplier_expires_at,
                ];
            } elseif ($groupMultiplier > 1.0) {
                $group = $this->groups()->where('xp_multiplier', $groupMultiplier)->first();

                return [
                    'type' => 'group',
                    'multiplier' => $groupMultiplier,
                    'group' => $group,
                ];
            }

            return [
                'type' => 'none',
                'multiplier' => 1.0,
            ];
        } catch (\Throwable $e) {
            return ['type' => 'none', 'multiplier' => 1.0];
        }
    }

    /**
     * Determine effective max status length (take highest from groups or fallback config + supporter bonus)
     */
    public function maxStatusLength(): int
    {
        $base = (int) config('xp.status_default_length', 2000);
        try {
            $groupMax = (int) ($this->groups()->max('max_status_length') ?? 0);
            if ($groupMax > $base) {
                $base = $groupMax;
            }
        } catch (\Throwable $e) { /* ignore */
        }

        return $base;
    }

    public function getAvatarUrlAttribute(): string
    {
        // If user prefers custom avatar and has one, use it even if Steam avatar exists
        if ($this->prefer_custom_avatar && ! empty($this->avatar)) {
            // If avatar already has full URL, return it
            if (str_starts_with($this->avatar, 'http') || str_starts_with($this->avatar, '//')) {
                return $this->avatar;
            }
            // If avatar starts with /storage/, it's already a full path
            if (str_starts_with($this->avatar, '/storage/')) {
                return url($this->avatar);
            }

            // Otherwise, prepend the storage path
            return asset('storage/'.$this->avatar);
        }

        // Priority: steam_avatar > custom avatar > gravatar
        if (! empty($this->steam_avatar)) {
            return $this->steam_avatar;
        }

        if (! empty($this->avatar)) {
            // If avatar already has full URL, return it
            if (str_starts_with($this->avatar, 'http') || str_starts_with($this->avatar, '//')) {
                return $this->avatar;
            }
            // If avatar starts with /storage/, it's already a full path
            if (str_starts_with($this->avatar, '/storage/')) {
                return url($this->avatar);
            }

            // Otherwise, prepend the storage path
            return asset('storage/'.$this->avatar);
        }

        $hash = md5(strtolower(trim($this->email ?? $this->name)));

        return "https://www.gravatar.com/avatar/{$hash}?d=identicon";
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** @return BelongsTo<Level, $this> */
    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot('last_read_at', 'left_at')
            ->wherePivotNull('left_at')
            ->withTimestamps();
    }

    /**
     * Users this user follows
     */
    public function follows()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    /**
     * Users following this user
     */
    public function followers()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'followed_id', 'follower_id')->withTimestamps();
    }

    /**
     * Users this user follows
     */
    public function following()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'followed_id')->withTimestamps();
    }

    /**
     * Post likes given by this user
     */
    public function likes()
    {
        return $this->hasMany(PostLike::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    /**
     * Topics the user follows
     */
    public function followedTopics()
    {
        return $this->belongsToMany(Topic::class, 'topic_follows')->withTimestamps();
    }

    public function isFollowingUser(User $other): bool
    {
        if ($this->id === $other->id) {
            return false;
        }

        return $this->follows()->where('followed_id', $other->id)->exists();
    }

    public function isFollowingTopic(Topic $topic): bool
    {
        return $this->followedTopics()->where('topic_id', $topic->id)->exists();
    }

    /**
     * Get server presence records for this user
     */
    public function serverPresence()
    {
        return $this->hasMany(ServerPresence::class);
    }

    /**
     * Get current online server presence for this user
     */
    public function currentServerPresence()
    {
        return $this->hasOne(ServerPresence::class)->where('is_online', true)->latest('last_seen_at');
    }

    /**
     * Get users this user is following who are currently online on servers
     */
    public function followedUsersOnline()
    {
        return $this->follows()
            ->whereHas('serverPresence', function ($query) {
                $query->where('is_online', true);
            })
            ->with(['activeServerPresence.server']);
    }

    /**
     * Current online server presence records
     */
    public function activeServerPresence()
    {
        return $this->hasMany(ServerPresence::class)->where('is_online', true);
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function unreadConversationsCount(): int
    {
        return $this->conversations()
            ->where(function ($query) {
                $query->whereNull('conversation_participants.last_read_at')
                    ->orWhereColumn('conversation_participants.last_read_at', '<', 'conversations.last_message_at');
            })
            ->count();
    }

    public function getProfileUrlAttribute(): string
    {
        return route('profile.public', ['username' => $this->name]);
    }

    public function getRoleColorClassAttribute(): string
    {
        // Determine a color class based on the highest-priority role
        $role = $this->getRoleNames()->first();

        return match ($role) {
            'Admin' => 'text-red-400 hover:text-red-300',
            'Moderator' => 'text-indigo-400 hover:text-indigo-300',
            'VIP', 'Donor' => 'text-amber-400 hover:text-amber-300',
            'Member' => 'text-emerald-400 hover:text-emerald-300',
            default => 'text-emerald-400 hover:text-emerald-300',
        };
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen && $this->last_seen->gte(now()->subMinutes(5));
    }

    public function getIsSiteBannedAttribute(): bool
    {
        if (! $this->site_banned_at) {
            return false;
        }
        if ($this->site_banned_until && $this->site_banned_until->isPast()) {
            return false;
        }

        return true;
    }

    public function bannedBy()
    {
        return $this->belongsTo(User::class, 'site_banned_by');
    }

    /**
     * Achievements earned by this user
     */
    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot(['awarded_at', 'awarded_by', 'progress_data'])
            ->withTimestamps()
            ->orderBy('user_achievements.awarded_at', 'desc');
    }

    /**
     * Badges owned by this user
     */
    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badge')
            ->withPivot(['awarded_at', 'awarded_by', 'note'])
            ->withTimestamps();
    }

    /**
     * User's favorite achievement to display on posts
     */
    public function favoriteAchievement()
    {
        return $this->belongsTo(Achievement::class, 'favorite_achievement_id');
    }

    /**
     * User's favorite badge to display on posts
     */
    public function favoriteBadge()
    {
        return $this->belongsTo(Badge::class, 'favorite_badge_id');
    }

    /**
     * Get total achievement points for this user
     */
    public function getTotalAchievementPointsAttribute(): int
    {
        return $this->achievements()->sum('points');
    }

    /**
     * Check if user has a specific achievement
     */
    public function hasAchievement(Achievement $achievement): bool
    {
        return $this->achievements()->where('achievement_id', $achievement->id)->exists();
    }

    /**
     * Award an achievement to this user
     */
    public function awardAchievement(Achievement $achievement, ?User $awardedBy = null, array $progressData = []): bool
    {
        if ($this->hasAchievement($achievement)) {
            return false; // Already has this achievement
        }

        $this->achievements()->attach($achievement->id, [
            'awarded_at' => now(),
            'awarded_by' => $awardedBy?->id,
            'progress_data' => json_encode($progressData),
        ]);

        return true;
    }

    protected static function booted(): void
    {
        static::saved(function (User $user) {
            if ($user->wasChanged('user_permissions')) {
                PermissionResolver::flush();
            }
        });
    }

    /**
     * Groups (many-to-many)
     *
     * @return BelongsToMany<Group, $this, GroupMembership>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_user')->using(GroupMembership::class)->withTimestamps();
    }

    /**
     * Highest-priority group for visual color/badge
     */
    public function primaryGroup(): ?Group
    {
        $groups = $this->relationLoaded('groups') ? $this->groups : $this->groups()->orderByDesc('priority')->get();

        return $groups->sortByDesc('priority')->first();
    }

    /**
     * Convenience accessor for color based on highest-priority group
     */
    public function getGroupColorAttribute(): ?string
    {
        return optional($this->primaryGroup())->color;
    }

    /**
     * Get the styled username HTML using the primary group's custom CSS or fallback to color
     */
    public function getStyledNameAttribute(): string
    {
        $primaryGroup = $this->primaryGroup();

        if ($primaryGroup && method_exists($primaryGroup, 'renderUserName')) {
            return $primaryGroup->renderUserName($this->name);
        }

        // Fallback to simple color styling
        $color = $this->group_color ?? '#22c55e';

        return '<span style="color: '.e($color).';">'.e($this->name).'</span>';
    }

    /**
     * Get styled name as HTML for safe rendering in views
     */
    public function styledName(): string
    {
        return $this->styled_name;
    }

    /**
     * Check if user has a permission via any of their groups (with caching for performance)
     */
    public function hasGroupPermission(string $permission): bool
    {
        // Cached for 15 minutes; the key carries the permissions generation, which changes whenever a
        // group, a group membership or personal permissions change, so revocations apply immediately.
        $cacheKey = 'user_permissions_'.$this->id.'_v'.PermissionResolver::version();
        $allPermissions = Cache::remember($cacheKey, 900, function () {
            $permissions = [];

            // First: individual user-level permissions (optional per-user overrides)
            $ownPerms = $this->user_permissions ?? [];
            if (is_array($ownPerms) && ! empty($ownPerms)) {
                $permissions = array_merge($permissions, $ownPerms);
            }

            // Group-based permissions
            $groups = $this->groups()->get();
            foreach ($groups as $group) {
                $groupPerms = $group->permissions ?? [];
                $permissions = array_merge($permissions, $groupPerms);
            }

            return array_unique($permissions);
        });

        // Check exact match first
        if (in_array($permission, $allPermissions)) {
            return true;
        }

        // Check wildcard permissions
        foreach ($allPermissions as $p) {
            if (! is_string($p)) {
                continue;
            }
            if (str_ends_with($p, '*')) {
                $prefix = rtrim($p, '*');
                if (str_starts_with($permission, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get a permission value from group settings
     *
     * @param  string  $key  The permission key
     * @param  mixed  $default  Default value if permission not found
     * @return mixed The permission value or default
     */
    public function getGroupPermissionValue(string $key, $default = null)
    {
        // First check user-level permission values
        $userPermValues = $this->permission_values ?? [];
        if (isset($userPermValues[$key])) {
            return $userPermValues[$key];
        }

        // Then check each group, starting with highest priority
        $groups = $this->relationLoaded('groups')
            ? $this->groups->sortByDesc('priority')
            : $this->groups()->orderByDesc('priority')->get();

        foreach ($groups as $group) {
            $groupPermValues = $group->permission_values ?? [];
            if (isset($groupPermValues[$key])) {
                return $groupPermValues[$key];
            }
        }

        return $default;
    }

    /**
     * Ensure the user belongs to only a single group: the highest-priority one.
     */
    public function enforceSingleHighestGroup(): void
    {
        try {
            $groups = $this->groups()->orderByDesc('priority')->get(['groups.id', 'priority']);
            $keep = $groups->first();
            if ($keep) {
                $this->groups()->sync([$keep->id]);
            }
        } catch (\Throwable $e) {
            // noop
        }
    }

    public function getPlayingServerAttribute(): ?Server
    {
        try {
            $cacheKey = 'user:'.$this->id.':playing_on_server';
            $sid = Cache::get($cacheKey);
            if ($sid) {
                $server = Server::find($sid);
                if ($server) {
                    return $server;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return null;
    }

    public function getPlayingServerFreshAttribute(): ?Server
    {
        // Cross-check the per-server list to avoid showing stale user presence
        try {
            $server = $this->playing_server; // existing accessor
            if (! $server) {
                return null;
            }
            $ids = Cache::get('server:'.$server->id.':playing_user_ids', []);
            if (! is_array($ids) || ! in_array($this->id, $ids)) {
                return null;
            }

            return $server;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Calculate XP from posts
     */
    public function getPostXpAttribute(): int
    {
        return $this->posts()->count() * config('xp.per_post', 5);
    }

    /**
     * Calculate XP from status updates
     */
    public function getStatusXpAttribute(): int
    {
        return $this->statusUpdates()->count() * config('xp.per_status_update', 3);
    }

    /**
     * Calculate XP from likes received
     */
    public function getLikesReceivedXpAttribute(): int
    {
        return $this->posts()->withCount('likes')->get()->sum('likes_count') * config('xp.per_like_received', 2);
    }

    /**
     * Calculate XP from likes sent
     */
    public function getLikesSentXpAttribute(): int
    {
        return $this->likesGiven()->count() * config('xp.per_like_given', 1);
    }

    /**
     * Calculate XP from status update likes received
     */
    public function getStatusLikesReceivedXpAttribute(): int
    {
        return $this->statusUpdates()->withCount('likes')->get()->sum('likes_count') * config('xp.per_status_like_received', 2);
    }

    /**
     * Calculate XP from status update likes sent
     */
    public function getStatusLikesSentXpAttribute(): int
    {
        return $this->statusLikesGiven()->count() * config('xp.per_status_like_given', 1);
    }

    /**
     * Calculate XP from daily logins
     */
    public function getLoginStreakXpAttribute(): int
    {
        $streak = 0;
        $currentDate = now()->toDateString();

        // Check consecutive days backwards from today
        for ($i = 0; $i < 10; $i++) {
            $checkDate = now()->subDays($i)->toDateString();
            $hasLogin = $this->userLogins()->where('login_date', $checkDate)->exists();

            if ($hasLogin) {
                $streak++;
            } else {
                break; // Streak broken
            }
        }

        return min($streak, 10) * config('xp.per_daily_login', 10); // Max 10 days
    }

    /**
     * Get total calculated XP from all activities
     */
    public function getCalculatedXpAttribute(): int
    {
        return $this->post_xp + $this->status_xp + $this->likes_received_xp + $this->likes_sent_xp +
               $this->status_likes_received_xp + $this->status_likes_sent_xp + $this->login_streak_xp;
    }

    /**
     * Recalculate and update total XP
     */
    public function recalculateTotalXp(): void
    {
        // Baseline seeding only – do not apply multiplier retroactively
        if (is_null($this->base_xp)) {
            $this->base_xp = $this->calculated_xp;
            $this->total_xp = $this->base_xp;
            $this->save();
        }
    }

    /**
     * Relationship for likes given to posts
     */
    public function likesGiven()
    {
        return $this->hasMany(PostLike::class);
    }

    /**
     * Relationship for status updates
     */
    public function statusUpdates()
    {
        return $this->hasMany(StatusUpdate::class);
    }

    /**
     * Relationship for status update likes given
     */
    public function statusLikesGiven()
    {
        return $this->hasMany(StatusUpdateLike::class);
    }

    /**
     * Relationship for user login tracking
     */
    public function userLogins()
    {
        return $this->hasMany(UserLogin::class);
    }

    /**
     * Record a daily login for XP tracking
     */
    public function recordDailyLogin(): void
    {
        $today = now()->toDateString();

        // Only record if not already recorded today
        if (! $this->userLogins()->where('login_date', $today)->exists()) {
            $this->userLogins()->create([
                'login_date' => $today,
                'ip_address' => request()->ip(),
            ]);

            // Update last_login_date
            $this->last_login_date = $today;
            $this->save();

            // Update XP for daily login
            $this->assignLevel();
        }
    }

    public function assignLevel()
    {
        // Ensure baseline exists (no retroactive multiplier)
        $this->recalculateTotalXp();

        $totalXp = (float) $this->total_xp;
        $level = Level::where('min_xp', '<=', $totalXp)
            ->where(function ($q) use ($totalXp) {
                $q->where('max_xp', '>=', $totalXp)
                    ->orWhereNull('max_xp');
            })
            ->orderBy('sort_order', 'desc')
            ->first();

        // Store current level before changing
        $previousLevel = $this->level;

        if ($level) {
            $this->level_id = $level->id;
            $this->save();
            // Ensure the in-memory relationship reflects the new level to prevent
            // duplicate level-up notifications on subsequent assignLevel() calls
            $this->setRelation('level', $level);
        } elseif ($defaultLevel = Level::default()->first()) {
            $this->level_id = $defaultLevel->id;
            $this->save();
            $this->setRelation('level', $defaultLevel);
        }

        // Send notification if level changed
        if ($level && (! $previousLevel || $previousLevel->id !== $level->id)) {
            try {
                $this->notify(new LevelUnlocked($level, $previousLevel));
            } catch (\Throwable $e) {
                // Log the error but don't fail the level assignment
                \Log::error('Failed to send level unlock notification: '.$e->getMessage());
            }
        }
    }

    /**
     * Assign level based on current total XP without recalculating
     * Used for manual XP assignments where we want to preserve the set value
     */
    public function assignLevelFromManualXp()
    {
        $totalXp = (float) $this->total_xp;
        $level = Level::where('min_xp', '<=', $totalXp)
            ->where(function ($q) use ($totalXp) {
                $q->where('max_xp', '>=', $totalXp)
                    ->orWhereNull('max_xp');
            })
            ->orderBy('sort_order', 'desc')
            ->first();

        // Store current level before changing (load relationship if needed)
        $previousLevel = $this->level_id ? $this->level : null;

        if ($level) {
            $this->level_id = $level->id;
            $this->save();
            // Reload the level relationship
            $this->load('level');
        } elseif ($defaultLevel = Level::default()->first()) {
            $this->level_id = $defaultLevel->id;
            $this->save();
            // Reload the level relationship
            $this->load('level');
        }

        // Send notification if level changed
        if ($level && (! $previousLevel || $previousLevel->id !== $level->id)) {
            try {
                $this->notify(new LevelUnlocked($level, $previousLevel));
            } catch (\Throwable $e) {
                // Log the error but don't fail the level assignment
                \Log::error('Failed to send level unlock notification: '.$e->getMessage());
            }
        }
    }

    /**
     * Add raw (unmultiplied) activity XP then apply multiplier ONLY to this delta.
     * Example: existing total_xp=33, delta=5, multiplier=1.25 => gain = 6.25 -> total=39.25
     */
    public function addActivityXp(int|float $rawDelta): void
    {
        // Negative deltas reverse earlier awards (e.g. unlike, deleted post).
        // Ignoring them let like/unlike cycles farm XP. Totals never go below 0.
        // Known limitation: a reversal uses the current multiplier, not the one
        // applied at award time; the planned XP ledger records both.
        if ($rawDelta == 0) {
            return;
        }
        // Seed baseline if needed
        if (is_null($this->base_xp)) {
            $this->base_xp = $this->calculated_xp;
            $this->total_xp = $this->base_xp;
        }
        $multiplier = $this->xpMultiplier();
        if ($multiplier <= 0) {
            $multiplier = 1.0;
        }
        $gain = $rawDelta * $multiplier; // can be fractional
        $this->base_xp = max(0.0, (float) $this->base_xp + $rawDelta);
        $this->total_xp = max(0.0, (float) $this->total_xp + $gain);
        $this->save();
    }

    /**
     * Get all subscriptions for this user
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /**
     * Get active subscriptions for this user
     */
    public function activeSubscriptions()
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->where('expires_at', '>', now());
    }

    /**
     * Get transactions for this user
     */
    public function subscriptionTransactions(): HasMany
    {
        return $this->hasMany(SubscriptionTransaction::class);
    }

    /**
     * Check if user has an active subscription
     */
    public function hasActiveSubscription(): bool
    {
        return $this->activeSubscriptions()->exists();
    }

    /**
     * Get the user's active subscription (if any)
     */
    public function getActiveSubscription(): ?UserSubscription
    {
        return $this->activeSubscriptions()->first();
    }

    /**
     * Get the user's current subscription (alias for getActiveSubscription)
     */
    public function currentSubscription(): ?UserSubscription
    {
        return $this->getActiveSubscription();
    }

    /**
     * Subscribe user to a plan
     */
    public function subscribeToPlan(SubscriptionPlan $plan, array $paymentData = []): UserSubscription
    {
        // Cancel any existing active subscriptions for this user
        $this->subscriptions()
            ->where('status', 'active')
            ->where('is_cancelled', false)
            ->update(['is_cancelled' => true, 'status' => 'cancelled']);

        $subscription = new UserSubscription([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addDays($plan->duration_days),
            'amount_paid' => $plan->price,
            'currency' => $plan->currency,
            'auto_renew' => $paymentData['auto_renew'] ?? false,
            'payment_id' => $paymentData['payment_id'] ?? null,
            'payment_provider' => $paymentData['payment_provider'] ?? null,
        ]);

        $this->subscriptions()->save($subscription);

        // Create transaction record
        if (! empty($paymentData['transaction_id'])) {
            $transaction = new SubscriptionTransaction([
                'subscription_id' => $subscription->id,
                'transaction_id' => $paymentData['transaction_id'],
                'payment_provider' => $paymentData['payment_provider'] ?? 'manual',
                'status' => $paymentData['status'] ?? 'completed',
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'transaction_type' => 'initial',
                'payment_data' => $paymentData,
            ]);
            $this->subscriptionTransactions()->save($transaction);
        }

        // Add user to the subscription's group if defined
        if ($plan->group_id) {
            $this->groups()->syncWithoutDetaching([$plan->group_id]);
        }

        // Add user to the subscription's badge if defined
        if ($plan->badge_id) {
            $this->badges()->syncWithoutDetaching([$plan->badge_id]);
        }

        // Set user's XP multiplier if plan has one
        if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
            $this->update(['individual_xp_multiplier' => $plan->xp_multiplier]);
        }

        // Send activation notification
        try {
            $this->notify(new SubscriptionActivated($subscription));
        } catch (\Throwable $e) {
            \Log::error('Failed to send subscription activation notification: '.$e->getMessage());
        }

        return $subscription;
    }

    /**
     * Cancel user's subscription and remove all benefits
     */
    public function cancelSubscription(UserSubscription $subscription, ?string $reason = null): bool
    {
        $plan = $subscription->plan;

        // Update subscription status
        $subscription->status = 'cancelled';
        $subscription->is_cancelled = true;
        $subscription->cancelled_at = now();
        $subscription->auto_renew = false;
        $subscription->cancellation_reason = $reason;
        $subscription->save();

        // Remove benefits (groups and badges) associated with this subscription
        if ($plan->group_id) {
            // Only remove the group if user doesn't have other active subscriptions with the same group
            $otherActiveSubscriptionsWithGroup = $this->subscriptions()
                ->whereNot('id', $subscription->id)
                ->where('status', 'active')
                ->whereHas('plan', function ($query) use ($plan) {
                    $query->where('group_id', $plan->group_id);
                })
                ->exists();

            if (! $otherActiveSubscriptionsWithGroup) {
                $this->groups()->detach($plan->group_id);
            }
        }

        if ($plan->badge_id) {
            // Only remove the badge if user doesn't have other active subscriptions with the same badge
            $otherActiveSubscriptionsWithBadge = $this->subscriptions()
                ->whereNot('id', $subscription->id)
                ->where('status', 'active')
                ->whereHas('plan', function ($query) use ($plan) {
                    $query->where('badge_id', $plan->badge_id);
                })
                ->exists();

            // Also check if the badge was manually assigned by admin
            $manuallyAssigned = $this->badges()
                ->wherePivot('badge_id', $plan->badge_id)
                ->wherePivot('awarded_by', '!=', null)
                ->exists();

            if (! $otherActiveSubscriptionsWithBadge && ! $manuallyAssigned) {
                $this->badges()->detach($plan->badge_id);
            }
        }

        // Reset XP multiplier if this was the only subscription providing it
        if ($plan->xp_multiplier && $plan->xp_multiplier > 1) {
            $hasOtherMultiplierSubscription = $this->subscriptions()
                ->whereNot('id', $subscription->id)
                ->where('status', 'active')
                ->whereHas('plan', function ($query) {
                    $query->where('xp_multiplier', '>', 1);
                })
                ->exists();

            if (! $hasOtherMultiplierSubscription) {
                $this->update(['individual_xp_multiplier' => null]); // Reset to default
            } else {
                // Find the highest multiplier from remaining active subscriptions
                $highestMultiplier = $this->subscriptions()
                    ->where('status', 'active')
                    ->whereHas('plan', function ($query) {
                        $query->where('xp_multiplier', '>', 1);
                    })
                    ->with('plan')
                    ->get()
                    ->max('plan.xp_multiplier');

                if ($highestMultiplier) {
                    $this->update(['individual_xp_multiplier' => $highestMultiplier]);
                }
            }
        }

        // Send cancellation notification
        try {
            $this->notify(new SubscriptionCancelled($subscription, $reason));
        } catch (\Throwable $e) {
            \Log::error('Failed to send subscription cancellation notification: '.$e->getMessage());
        }

        \Log::info('Subscription cancelled and benefits revoked', [
            'user_id' => $this->id,
            'subscription_id' => $subscription->id,
            'plan_name' => $plan->name,
            'reason' => $reason,
        ]);

        return true;
    }

    // ============================
    // ATTACHMENT PERMISSIONS
    // ============================

    /**
     * Check if user can upload attachments
     */
    public function canUploadAttachments(): bool
    {
        return $this->groups()->where('can_upload_attachments', true)->exists();
    }

    /**
     * Check if user can download attachments
     */
    public function canDownloadAttachments(): bool
    {
        return $this->groups()->where('can_download_attachments', true)->exists();
    }

    /**
     * Check if user can delete their own attachments
     */
    public function canDeleteOwnAttachments(): bool
    {
        return $this->groups()->where('can_delete_own_attachments', true)->exists();
    }

    /**
     * Check if user can delete any attachments (admin permission)
     */
    public function canDeleteAnyAttachments(): bool
    {
        return $this->groups()->where('can_delete_any_attachments', true)->exists();
    }

    /**
     * Get maximum attachment size allowed for this user (in bytes)
     */
    public function getMaxAttachmentSize(): int
    {
        return $this->groups()->max('max_attachment_size') ?? 0;
    }

    /**
     * Get maximum number of attachments per post for this user
     */
    public function getMaxAttachmentsPerPost(): int
    {
        return $this->groups()->max('max_attachments_per_post') ?? 0;
    }

    /**
     * Get daily attachment quota for this user (in bytes)
     */
    public function getDailyAttachmentQuota(): int
    {
        return $this->groups()->max('daily_attachment_quota') ?? 0;
    }

    /**
     * Get bytes of attachments uploaded today
     */
    public function getTodayAttachmentUsage(): int
    {
        return $this->hasMany(Attachment::class)
            ->whereDate('created_at', today())
            ->sum('file_size');
    }

    /**
     * Check if user has remaining quota for today
     */
    public function hasAttachmentQuotaRemaining(int $additionalBytes = 0): bool
    {
        $quota = $this->getDailyAttachmentQuota();
        if ($quota <= 0) {
            return false;
        }

        $used = $this->getTodayAttachmentUsage();

        return ($used + $additionalBytes) <= $quota;
    }

    /**
     * Get allowed attachment MIME types for this user
     */
    public function getAllowedAttachmentTypes(): array
    {
        // Get all allowed types from user's groups
        $allowedTypes = [];
        foreach ($this->groups as $group) {
            if (! empty($group->allowed_attachment_types)) {
                $allowedTypes = array_merge($allowedTypes, $group->allowed_attachment_types);
            }
        }

        // If no specific allowed types, use default safe types
        if (empty($allowedTypes)) {
            $allowedTypes = [
                // Images
                'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
                // Documents
                'application/pdf', 'text/plain',
                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                // Archives
                'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed',
                // Audio
                'audio/mpeg', 'audio/wav', 'audio/ogg',
                // Video
                'video/mp4', 'video/webm', 'video/ogg',
            ];
        }

        // Remove any blocked types
        $blockedTypes = [];
        foreach ($this->groups as $group) {
            if (! empty($group->blocked_attachment_types)) {
                $blockedTypes = array_merge($blockedTypes, $group->blocked_attachment_types);
            }
        }

        return array_diff($allowedTypes, $blockedTypes);
    }

    /**
     * Check if user can upload a specific MIME type
     */
    public function canUploadMimeType(string $mimeType): bool
    {
        return in_array($mimeType, $this->getAllowedAttachmentTypes());
    }

    /**
     * Check if user needs approval for attachments
     */
    public function attachmentRequiresApproval(): bool
    {
        return $this->groups()->where('attachments_require_approval', true)->exists();
    }

    /**
     * Check if user can upload executable files
     */
    public function canUploadExecutableFiles(): bool
    {
        return $this->groups()->where('can_upload_executable_files', true)->exists();
    }

    /**
     * Check if user can bypass virus scanning
     */
    public function canBypassVirusScan(): bool
    {
        return $this->groups()->where('bypass_virus_scan', true)->exists();
    }

    /**
     * Check if user can delete a specific attachment
     */
    public function canDeleteAttachment(Attachment $attachment): bool
    {
        // Can delete any attachments (admin permission)
        if ($this->canDeleteAnyAttachments()) {
            return true;
        }

        // Can delete own attachments and owns this attachment
        if ($this->canDeleteOwnAttachments() && $attachment->user_id === $this->id) {
            return true;
        }

        return false;
    }

    /**
     * Get user's attachments
     */
    public function attachments()
    {
        return $this->hasMany(Attachment::class);
    }
}
