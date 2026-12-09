# Permissions

## How a member's permissions are decided

1. **Groups.** A member has every permission of every group they belong to.
2. **Personal permissions.** Admins can add permissions to a single account
   (Admin → Members → Edit). They are added on top of the groups.
3. **Wildcards.** A permission ending in `*` covers every permission that starts
   with it: `access_category_*` lets a member see every forum category.
4. **There are no "deny" rules.** To take a permission away, remove it from the
   group (or the personal list) that grants it.

Admin → Community → **Permissions** shows every group side by side and, for any
member, which group or personal grant gives them each permission.

Changes apply on the member's next request; nothing is cached past a change.

## The Admin role and staff

The **Admin role** opens every Admin CP area. It is assigned to members of the
`Administrator` group and through Members → Edit.

Other staff enter the Admin CP with the `access_admin_panel` permission and then
see only the areas their permissions allow:

| Area | Permission |
|---|---|
| Groups, Permissions | `manage_groups` |
| Cosmetics, Badges | `manage_cosmetics` |
| Sidebar widgets, Notifications | `manage_settings` |
| Server console | `access_server_console`, `view_server_logs`, `manage_servers` |
| Chat rooms | `moderate_chat` |

Everything else (members and roles, forums, settings, appearance, health,
licence, updates, modules, achievements, levels, attachments) is for
administrators only. A new Admin CP page is administrator-only until it is
added to `App\Platform\Admin\AdminCapabilities`.

Safeguards for delegated staff:

* only administrators can change or join the `Administrator` group;
* staff can grant only permissions they have themselves;
* every change is written to the audit log.
