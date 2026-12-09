@extends('admin.layouts.app')

@section('content')
  
  
<div class="max-w-5xl mx-auto p-4">
  <div class="flex items-center justify-between mb-4">
    <h1 class="text-2xl font-semibold">User Groups</h1>
    <a href="{{ route('admin.groups.create') }}" class="px-3 py-2 bg-orange-600 text-white rounded">New Group</a>
  </div>

  @if(session('status'))
    <div class="mb-3 p-3 bg-orange-50 text-orange-700 rounded">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="mb-3 p-3 bg-red-50 text-red-700 rounded">{{ $errors->first() }}</div>
  @endif

  <div class="bg-white/5 rounded border border-white/10 overflow-hidden">
    <table class="w-full text-sm">
      <thead class="bg-white/10">
        <tr>
          <th class="p-3 text-left">Name</th>
          <th class="p-3 text-left">Color</th>
          <th class="p-3 text-left">Priority</th>
          <th class="p-3 text-left">Members</th>
          <th class="p-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($groups as $g)
          <tr class="border-t border-white/10">
            <td class="p-3 font-medium">{{ $g->name }}</td>
            <td class="p-3"><span class="inline-flex items-center gap-2"><span class="inline-block w-5 h-5 rounded" style="background: {{ $g->color }}"></span><code>{{ $g->color }}</code></span></td>
            <td class="p-3">{{ $g->priority }}</td>
            <td class="p-3">{{ $g->users_count }}</td>
            <td class="p-3 text-right">
              <a class="px-2 py-1 text-indigo-400 hover:underline" href="{{ route('admin.groups.edit', $g) }}">Edit</a>
              <form action="{{ route('admin.groups.destroy', $g) }}" method="POST" class="inline" onsubmit="return confirm('Delete this group?')">
                @csrf @method('DELETE')
                <button class="px-2 py-1 text-red-400 hover:underline" @if(in_array($g->name, ['Admin','Administrator','Moderator','VIP','Member','Banned'])) disabled title="Default group" @endif>Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="p-4" colspan="5">No groups found</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-4">{{ $groups->links() }}</div>
</div>
@endsection

