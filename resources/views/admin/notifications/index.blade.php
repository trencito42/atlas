<x-admin-layout>
    <div class="bg-zinc-900 rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-white">Notifications</h1>
            <a href="{{ route('admin.notifications.create') }}" class="bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-md transition-colors">
                Send New Notification
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-zinc-300">
                <thead class="text-xs text-zinc-400 uppercase bg-zinc-800">
                    <tr>
                        <th class="px-6 py-3">User</th>
                        <th class="px-6 py-3">Title</th>
                        <th class="px-6 py-3">Type</th>
                        <th class="px-6 py-3">Read</th>
                        <th class="px-6 py-3">Created</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $notification)
                        <tr class="border-b border-zinc-700">
                            <td class="px-6 py-4">{{ $notification->user->name }}</td>
                            <td class="px-6 py-4">{{ $notification->title }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded {{ $notification->type === 'error' ? 'bg-red-500' : ($notification->type === 'warning' ? 'bg-yellow-500' : ($notification->type === 'success' ? 'bg-green-500' : 'bg-blue-500')) }} text-white">
                                    {{ ucfirst($notification->type) }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                @if($notification->isRead())
                                    <span class="text-green-400">Yes</span>
                                @else
                                    <span class="text-red-400">No</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">{{ $notification->created_at->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-zinc-500">No notifications found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $notifications->links() }}
        </div>
    </div>
</x-admin-layout>