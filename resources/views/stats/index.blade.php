@extends('layouts.app')

@section('title', 'Site Statistics - ' . config('product.community.name'))
@section('content')
<div class="min-h-screen bg-zinc-950">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <h1 class="text-2xl sm:text-3xl font-bold text-white mb-6">{{ config('product.community.name') }} Statistics</h1>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
      <div class="bg-zinc-900 border border-zinc-800 rounded p-4 text-center">
        <div class="text-sm text-zinc-400">Users</div>
        <div class="text-2xl font-bold text-white">{{ $totals['users'] }}</div>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-4 text-center">
        <div class="text-sm text-zinc-400">Posts</div>
        <div class="text-2xl font-bold text-white">{{ $totals['posts'] }}</div>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-4 text-center">
        <div class="text-sm text-zinc-400">Topics</div>
        <div class="text-2xl font-bold text-white">{{ $totals['topics'] }}</div>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-4 text-center">
        <div class="text-sm text-zinc-400">Servers</div>
        <div class="text-2xl font-bold text-white">{{ $totals['servers'] }}</div>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-4 text-center">
        <div class="text-sm text-zinc-400">Servers Online</div>
        <div class="text-2xl font-bold text-orange-400">{{ $totals['servers_online'] }}</div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="bg-zinc-900 border border-zinc-800 rounded p-6">
        <h2 class="text-lg font-semibold text-white mb-3">Top Forums</h2>
        <ul class="space-y-2">
          @foreach($topForums as $forum)
            <li class="flex justify-between text-sm">
              <span class="text-zinc-300 truncate">{{ $forum->name }}</span>
              <span class="text-zinc-500">{{ $forum->topics_count }} topics</span>
            </li>
          @endforeach
        </ul>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-6">
        <h2 class="text-lg font-semibold text-white mb-3">Top Posters</h2>
        <ul class="space-y-2">
          @foreach($topPosters as $u)
            <li class="flex justify-between text-sm">
              <span class="text-zinc-300 truncate">{{ $u->name }}</span>
              <span class="text-zinc-500">{{ $u->posts_count }} posts</span>
            </li>
          @endforeach
        </ul>
      </div>
      <div class="bg-zinc-900 border border-zinc-800 rounded p-6">
        <h2 class="text-lg font-semibold text-white mb-3">Top Servers (by players)</h2>
        <ul class="space-y-2">
          @foreach($topServers as $s)
            <li class="flex justify-between text-sm">
              <span class="text-zinc-300 truncate">{{ $s->name }}</span>
              <span class="text-zinc-500">{{ $s->latestStat->players ?? 0 }}/{{ $s->latestStat->max_players ?? 0 }}</span>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection

