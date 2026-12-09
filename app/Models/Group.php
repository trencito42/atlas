<?php

namespace App\Models;

use App\Platform\Permissions\PermissionResolver;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Group extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'color', 'use_custom_css', 'css_prefix', 'css_suffix', 'description', 'permissions', 'priority', 'show_in_legend', 'legend_order',
        // Supporter & cosmetic related
        'is_supporter', 'xp_multiplier', 'max_status_length', 'avatar_frame_style', 'perks',
        // Content length requirements
        'min_post_length', 'min_topic_content_length',
        // Attachment permissions
        'can_upload_attachments', 'can_download_attachments', 'can_delete_own_attachments', 'can_delete_any_attachments',
        'max_attachment_size', 'max_attachments_per_post', 'daily_attachment_quota',
        'allowed_attachment_types', 'blocked_attachment_types',
        'attachments_require_approval', 'can_upload_executable_files', 'bypass_virus_scan',
    ];

    protected $casts = [
        'permissions' => 'array',
        'priority' => 'integer',
        'show_in_legend' => 'boolean',
        'legend_order' => 'integer',
        'use_custom_css' => 'boolean',
        'is_supporter' => 'boolean',
        'xp_multiplier' => 'float',
        'max_status_length' => 'integer',
        'min_post_length' => 'integer',
        'min_topic_content_length' => 'integer',
        'perks' => 'array',
        // Attachment permissions casts
        'can_upload_attachments' => 'boolean',
        'can_download_attachments' => 'boolean',
        'can_delete_own_attachments' => 'boolean',
        'can_delete_any_attachments' => 'boolean',
        'max_attachment_size' => 'integer',
        'max_attachments_per_post' => 'integer',
        'daily_attachment_quota' => 'integer',
        'allowed_attachment_types' => 'array',
        'blocked_attachment_types' => 'array',
        'attachments_require_approval' => 'boolean',
        'can_upload_executable_files' => 'boolean',
        'bypass_virus_scan' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => PermissionResolver::flush());
        static::deleted(fn () => PermissionResolver::flush());
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_user')->using(GroupMembership::class)->withTimestamps();
    }

    public function scopeOrdered($query)
    {
        return $query->orderByDesc('priority')->orderBy('name');
    }

    /**
     * Get the styled name HTML for this group
     */
    public function getStyledNameAttribute($userName = null): string
    {
        $displayName = $userName ?? $this->name;

        if ($this->use_custom_css && (! empty($this->css_prefix) || ! empty($this->css_suffix))
            && self::isSafeStyleMarkup((string) $this->css_prefix, (string) $this->css_suffix)) {
            return $this->css_prefix.e($displayName).$this->css_suffix;
        }

        // Fallback to simple color styling
        return '<span style="color: '.e($this->color).';">'.e($displayName).'</span>';
    }

    /**
     * Username styling markup is rendered unescaped, so only a strict subset is
     * accepted: opening formatting tags with class/style attributes in the
     * prefix and matching closing tags in the suffix. Styles may not load
     * resources or run script. Anything else falls back to the plain colour.
     */
    public static function isSafeStyleMarkup(string $prefix, string $suffix): bool
    {
        $tags = 'span|b|strong|i|em|u|s|small';
        $attr = '\s+(?:class|style)\s*=\s*"[^"<>]*"';

        if (! preg_match('#^(?:\s*<(?:'.$tags.')(?:'.$attr.')*\s*>)*\s*$#i', $prefix)) {
            return false;
        }
        if (! preg_match('#^(?:\s*</(?:'.$tags.')\s*>)*\s*$#i', $suffix)) {
            return false;
        }
        if (preg_match('#url\s*\(|expression|javascript:|@import|behavior|\\\\|&#i', $prefix)) {
            return false;
        }

        // Every opened tag must be closed by the suffix.
        return preg_match_all('#<(?!/)#', $prefix) === preg_match_all('#</#', $suffix);
    }

    /**
     * Render a user's name with this group's styling
     */
    public function renderUserName(string $userName): string
    {
        return $this->getStyledNameAttribute($userName);
    }
}
