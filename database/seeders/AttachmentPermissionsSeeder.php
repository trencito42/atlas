<?php

namespace Database\Seeders;

use App\Models\Group;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AttachmentPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Default safe file types
        $defaultAllowedTypes = [
            // Images
            'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
            // Documents
            'application/pdf', 'text/plain', 'text/csv',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            // Archives
            'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed',
            // Audio
            'audio/mpeg', 'audio/wav', 'audio/ogg',
            // Video (limited)
            'video/mp4', 'video/webm'
        ];

        // Dangerous file types to block by default
        $blockedTypes = [
            'application/x-executable', 'application/x-msdownload', 'application/x-msdos-program',
            'application/x-winexe', 'application/x-bat', 'application/x-sh', 'text/x-script.sh',
            'application/x-php', 'text/x-php', 'application/x-httpd-php'
        ];

        // Update groups with attachment permissions based on their role
        $groupPermissions = [
            // Admin - Full permissions
            'admin' => [
                'can_upload_attachments' => true,
                'can_download_attachments' => true,
                'can_delete_own_attachments' => true,
                'can_delete_any_attachments' => true,
                'max_attachment_size' => 50 * 1024 * 1024, // 50MB
                'max_attachments_per_post' => 20,
                'daily_attachment_quota' => 500 * 1024 * 1024, // 500MB
                'allowed_attachment_types' => null, // null = all allowed
                'blocked_attachment_types' => [],
                'attachments_require_approval' => false,
                'can_upload_executable_files' => true,
                'bypass_virus_scan' => true,
            ],
            
            // Moderator - High permissions
            'moderator' => [
                'can_upload_attachments' => true,
                'can_download_attachments' => true,
                'can_delete_own_attachments' => true,
                'can_delete_any_attachments' => true,
                'max_attachment_size' => 25 * 1024 * 1024, // 25MB
                'max_attachments_per_post' => 15,
                'daily_attachment_quota' => 250 * 1024 * 1024, // 250MB
                'allowed_attachment_types' => $defaultAllowedTypes,
                'blocked_attachment_types' => $blockedTypes,
                'attachments_require_approval' => false,
                'can_upload_executable_files' => false,
                'bypass_virus_scan' => false,
            ],

            // VIP/Premium - Enhanced permissions
            'vip' => [
                'can_upload_attachments' => true,
                'can_download_attachments' => true,
                'can_delete_own_attachments' => true,
                'can_delete_any_attachments' => false,
                'max_attachment_size' => 15 * 1024 * 1024, // 15MB
                'max_attachments_per_post' => 10,
                'daily_attachment_quota' => 150 * 1024 * 1024, // 150MB
                'allowed_attachment_types' => $defaultAllowedTypes,
                'blocked_attachment_types' => $blockedTypes,
                'attachments_require_approval' => false,
                'can_upload_executable_files' => false,
                'bypass_virus_scan' => false,
            ],

            // Member - Standard permissions
            'member' => [
                'can_upload_attachments' => true,
                'can_download_attachments' => true,
                'can_delete_own_attachments' => true,
                'can_delete_any_attachments' => false,
                'max_attachment_size' => 5 * 1024 * 1024, // 5MB
                'max_attachments_per_post' => 5,
                'daily_attachment_quota' => 50 * 1024 * 1024, // 50MB
                'allowed_attachment_types' => array_diff($defaultAllowedTypes, [
                    'video/mp4', 'video/webm' // Remove video for basic members
                ]),
                'blocked_attachment_types' => $blockedTypes,
                'attachments_require_approval' => false,
                'can_upload_executable_files' => false,
                'bypass_virus_scan' => false,
            ],

            // Guest/New User - Limited permissions
            'guest' => [
                'can_upload_attachments' => false,
                'can_download_attachments' => true,
                'can_delete_own_attachments' => false,
                'can_delete_any_attachments' => false,
                'max_attachment_size' => 0,
                'max_attachments_per_post' => 0,
                'daily_attachment_quota' => 0,
                'allowed_attachment_types' => [],
                'blocked_attachment_types' => $blockedTypes,
                'attachments_require_approval' => true,
                'can_upload_executable_files' => false,
                'bypass_virus_scan' => false,
            ],
        ];

        foreach ($groupPermissions as $groupSlug => $permissions) {
            // Find groups by slug or name (case insensitive)
            $groups = Group::whereRaw('LOWER(slug) = ? OR LOWER(name) = ?', [
                strtolower($groupSlug), 
                strtolower($groupSlug)
            ])->get();

            if ($groups->isEmpty()) {
                // Try alternative names
                $alternativeNames = [
                    'admin' => ['administrator', 'administrators'],
                    'moderator' => ['moderators', 'mod', 'mods'],
                    'vip' => ['premium', 'supporter', 'donator'],
                    'member' => ['members', 'user', 'users', 'default'],
                    'guest' => ['guests', 'new', 'unverified']
                ];

                if (isset($alternativeNames[$groupSlug])) {
                    foreach ($alternativeNames[$groupSlug] as $altName) {
                        $groups = Group::whereRaw('LOWER(slug) = ? OR LOWER(name) = ?', [
                            strtolower($altName), 
                            strtolower($altName)
                        ])->get();
                        
                        if ($groups->isNotEmpty()) {
                            break;
                        }
                    }
                }
            }

            foreach ($groups as $group) {
                $group->update($permissions);
                $this->command->info("Updated attachment permissions for group: {$group->name}");
            }
        }

        // Set default permissions for any remaining groups without attachment permissions
        $groupsWithoutPermissions = Group::where('can_upload_attachments', false)
            ->whereNull('max_attachment_size')
            ->get();

        foreach ($groupsWithoutPermissions as $group) {
            // Default to member-level permissions for unknown groups
            $group->update($groupPermissions['member']);
            $this->command->info("Set default attachment permissions for group: {$group->name}");
        }

        $this->command->info('Attachment permissions seeding completed!');
    }
}
