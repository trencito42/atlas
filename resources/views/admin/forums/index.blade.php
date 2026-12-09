@extends('admin.layouts.app')

@section('title', 'Forum Management - Admin Panel - ' . config('product.community.name'))
@section('description', 'Manage and organize forums and categories in the ' . config('product.community.name') . ' admin panel.')

@section('content')
<div class="py-6 lg:py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-6 lg:mb-8">
            <div>
                <h1 class="text-2xl lg:text-3xl font-bold text-white mb-2 flex items-center">
                    <i class="fas fa-comments text-orange-500 mr-3"></i>
                    Forum Management
                </h1>
                <p class="text-zinc-400 text-sm lg:text-base">Organize and manage forum categories and discussions</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('admin.forums.create') }}" 
                   class="inline-flex items-center justify-center px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <i class="fas fa-plus mr-2"></i> Create Forum
                </a>
                <a href="{{ route('admin.dashboard') }}" 
                   class="inline-flex items-center justify-center px-4 py-2 bg-zinc-700 hover:bg-zinc-600 border border-zinc-600 text-white rounded-lg font-medium transition-colors touch-manipulation">
                    <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
                </a>
            </div>
        </div>

        @if(session('status'))
            <div class="mb-6 bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i>{{ session('status') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded-lg">
                    <div class="flex items-center mb-2">
                        <i class="fas fa-exclamation-triangle mr-2 text-orange-400"></i>
                        <span class="font-medium text-orange-400">Please fix the following errors:</span>
                    </div>
                    <ul class="list-disc list-inside text-sm space-y-1 text-orange-400">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                </ul>
            </div>
        @endif

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6 lg:mb-8">
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-folder text-blue-400"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">{{ $categories->count() }}</div>
                        <div class="text-sm text-zinc-400">Categories</div>
                    </div>
                </div>
            </div>
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-green-500/20 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-comments text-green-400"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">{{ $allForums->where('parent_id', '!=', null)->where('server_id', null)->count() }}</div>
                        <div class="text-sm text-zinc-400">Forums</div>
                    </div>
                </div>
            </div>
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg p-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-purple-500/20 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-server text-purple-400"></i>
                    </div>
                    <div>
                        <div class="text-2xl font-bold text-white">{{ $allForums->where('server_id', '!=', null)->count() }}</div>
                        <div class="text-sm text-zinc-400">Server Forums</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Grouped Forums -->
        <div class="space-y-8">
            <!-- Categories and their sub-forums -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="px-4 sm:px-6 py-3 bg-zinc-800/50 border-b border-zinc-800 flex items-center">
                    <i class="fas fa-folder text-blue-400 mr-2"></i>
                    <h3 class="text-sm font-semibold text-white">Categories & Sub-forums</h3>
                </div>
                <div class="p-4 sm:p-6">
                    @php
                        function renderForumHierarchy($forum, $level = 0) {
                            $indent = $level * 24; // 24px per level
                            $iconSize = $level === 0 ? 'w-8 h-8' : 'w-6 h-6';
                            $textSize = $level === 0 ? 'text-base' : ($level === 1 ? 'text-sm' : 'text-xs');
                            $fontWeight = $level === 0 ? 'font-bold' : ($level === 1 ? 'font-medium' : 'font-normal');
                            
                            // Set forum type badge
                            $typeColor = '';
                            $typeBadge = '';
                            
                            if ($forum->isCategory()) {
                                $typeColor = 'blue';
                                $typeBadge = 'Category';
                            } elseif ($forum->isForum()) {
                                $typeColor = 'green';
                                $typeBadge = 'Forum';
                            } elseif ($forum->isSubforum()) {
                                $typeColor = 'amber';
                                $typeBadge = 'Subforum';
                            } elseif ($forum->isServerForum()) {
                                $typeColor = 'purple';
                                $typeBadge = 'Server';
                            }
                            
                            echo '<div class="mb-' . ($level === 0 ? '6' : '2') . '">';
                            echo '<div class="flex items-center justify-between" style="margin-left: ' . $indent . 'px;">';
                            echo '<div class="flex items-center">';
                            echo '<div class="' . $iconSize . ' bg-zinc-700 rounded-lg flex items-center justify-center mr-3">';
                            
                            // Use the icon rendering method
                            if ($forum->icon) {
                                echo $forum->getIconHtml('text-orange-400', 'text-sm');
                            } else {
                                echo $forum->getDefaultIconHtml('text-orange-400', 'text-sm');
                            }
                            
                            echo '</div>';
                            echo '<div>';
                            echo '<div class="text-white ' . $fontWeight . ' ' . $textSize . '">' . e($forum->name);
                            
                            // Show type badge
                            echo ' <span class="text-xs px-1.5 py-0.5 rounded-full bg-' . $typeColor . '-500/20 text-' . $typeColor . '-400 ml-2">' . $typeBadge . '</span>';
                            
                            echo '</div>';
                            if ($forum->description && $level === 0) {
                                echo '<div class="text-xs text-zinc-400">' . e(\Illuminate\Support\Str::limit($forum->description, 90)) . '</div>';
                            }
                            echo '</div>';
                            echo '</div>';
                            echo '<div class="flex items-center gap-2">';
                            if ($level > 0) {
                                echo '<span class="text-xs text-zinc-400">' . $forum->getAllTopicsCount() . ' topics</span>';
                            }
                            echo '<form method="POST" action="' . route('admin.forums.move', [$forum, 'direction' => 'up']) . '" style="display:inline;">';
                            echo csrf_field();
                            echo '<button type="submit" class="px-2 py-1 text-xs bg-zinc-700 hover:bg-zinc-600 rounded" title="Move Up"><i class="fas fa-arrow-up"></i></button>';
                            echo '</form>';
                            echo '<form method="POST" action="' . route('admin.forums.move', [$forum, 'direction' => 'down']) . '" style="display:inline;">';
                            echo csrf_field();
                            echo '<button type="submit" class="px-2 py-1 text-xs bg-zinc-700 hover:bg-zinc-600 rounded" title="Move Down"><i class="fas fa-arrow-down"></i></button>';
                            echo '</form>';
                            echo '<a href="' . route('admin.forums.edit', $forum) . '" class="px-2 py-1 text-xs bg-blue-500 hover:bg-blue-600 text-white rounded"><i class="fas fa-edit"></i></a>';
                            echo '</div>';
                            echo '</div>';
                            
                            // Only show non-server forums in this section
                            $childrenForums = $forum->children->filter(fn($f) => is_null($f->server_id))->sortBy('sort_order');
                            
                            if ($childrenForums->count() > 0) {
                                foreach ($childrenForums as $child) {
                                    renderForumHierarchy($child, $level + 1);
                                }
                            } elseif ($level === 0) {
                                echo '<div class="text-xs text-zinc-500" style="margin-left: ' . ($indent + 44) . 'px; margin-top: 8px;">No sub-forums</div>';
                            }
                            
                            echo '</div>';
                        }
                    @endphp
                    
                    @forelse($categories as $category)
                        @php renderForumHierarchy($category); @endphp
                    @empty
                        <div class="text-sm text-zinc-400">No categories yet.</div>
                    @endforelse
                </div>
            </div>

            <!-- Server forums grouped by server -->
            <div class="bg-zinc-900 border border-zinc-800 rounded-lg">
                <div class="px-4 sm:px-6 py-3 bg-zinc-800/50 border-b border-zinc-800 flex items-center">
                    <i class="fas fa-server text-purple-400 mr-2"></i>
                    <h3 class="text-sm font-semibold text-white">Server Forums (grouped by server)</h3>
                </div>
                <div class="p-4 sm:p-6">
                    @php
                        $servers = \App\Models\Server::with(['forums' => function($q){ $q->orderBy('name'); }])->orderBy('name')->get();
                        
                        function renderServerForumHierarchy($forum, $level = 1) {
                            $indent = $level * 20;
                            $iconSize = $level === 1 ? 'w-6 h-6' : 'w-5 h-5';
                            $textSize = $level === 1 ? 'text-sm' : 'text-xs';
                            $fontWeight = $level === 1 ? 'font-medium' : 'font-normal';
                            
                            echo '<div class="' . ($level === 1 ? 'mb-2' : 'mb-1') . '">';
                            echo '<div class="flex items-center justify-between" style="margin-left: ' . $indent . 'px;">';
                            echo '<div class="flex items-center">';
                            echo '<div class="' . $iconSize . ' bg-zinc-700 rounded flex items-center justify-center mr-2">';
                            
                            // Use the new icon rendering method
                            if ($forum->icon) {
                                echo $forum->getIconHtml('text-orange-400', 'text-xs');
                            } else {
                                echo $forum->getDefaultIconHtml('text-orange-400', 'text-xs');
                            }
                            
                            echo '</div>';
                            echo '<div class="' . $textSize . ' text-zinc-' . ($level === 1 ? '200' : '300') . ' ' . $fontWeight . '">' . e($forum->name) . '</div>';
                            echo '</div>';
                            echo '<div class="flex items-center gap-2">';
                            echo '<span class="text-' . ($level === 1 ? 'xs' : '[11px]') . ' text-zinc-' . ($level === 1 ? '400' : '500') . '">' . $forum->getAllTopicsCount() . ' topics</span>';
                            echo '<form method="POST" action="' . route('admin.forums.move', [$forum, 'direction' => 'up']) . '" style="display:inline;">';
                            echo csrf_field();
                            echo '<button type="submit" class="ml-' . ($level === 1 ? '2' : '1') . ' px-' . ($level === 1 ? '2' : '1.5') . ' py-' . ($level === 1 ? '0.5' : '0.5') . ' bg-zinc-700 hover:bg-zinc-600 rounded text-zinc-200 text-' . ($level === 1 ? 'sm' : '[10px]') . '" title="Move Up"><i class="fas fa-arrow-up"></i></button>';
                            echo '</form>';
                            echo '<form method="POST" action="' . route('admin.forums.move', [$forum, 'direction' => 'down']) . '" style="display:inline;">';
                            echo csrf_field();
                            echo '<button type="submit" class="ml-' . ($level === 1 ? '1' : '0') . ' px-' . ($level === 1 ? '2' : '1.5') . ' py-' . ($level === 1 ? '0.5' : '0.5') . ' bg-zinc-700 hover:bg-zinc-600 rounded text-zinc-200 text-' . ($level === 1 ? 'sm' : '[10px]') . '" title="Move Down"><i class="fas fa-arrow-down"></i></button>';
                            echo '</form>';
                            echo '<a href="' . route('admin.forums.edit', $forum) . '" class="ml-' . ($level === 1 ? '2' : '1') . ' px-' . ($level === 1 ? '2' : '1.5') . ' py-' . ($level === 1 ? '0.5' : '0.5') . ' bg-zinc-700 hover:bg-zinc-600 rounded text-zinc-200 text-' . ($level === 1 ? 'sm' : '[10px]') . '">Edit</a>';
                            echo '</div>';
                            echo '</div>';
                            
                            if ($forum->children && $forum->children->count() > 0) {
                                foreach ($forum->children as $child) {
                                    renderServerForumHierarchy($child, $level + 1);
                                }
                            }
                            
                            echo '</div>';
                        }
                    @endphp
                    
                    @forelse($servers as $srv)
                        @php
                            $srvForums = $srv->forums;
                            $topLevel = $srvForums->where('parent_id', null);
                        @endphp
                        <div class="mb-6">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-purple-700/20 rounded-lg flex items-center justify-center mr-3">
                                    <i class="fas fa-server text-purple-400 text-sm"></i>
                                </div>
                                <div>
                                    <div class="text-white font-medium">{{ $srv->name }}</div>
                                    <div class="text-xs text-zinc-500">{{ strtoupper($srv->game_type) }}</div>
                                </div>
                            </div>
                            @if($topLevel->count())
                                <div class="mt-3">
                                    @foreach($topLevel as $tf)
                                        @php renderServerForumHierarchy($tf); @endphp
                                    @endforeach
                                </div>
                            @else
                                <div class="mt-2 ml-11 text-xs text-zinc-500">No forums for this server</div>
                            @endif
                        </div>
                    @empty
                        <div class="text-sm text-zinc-400">No servers configured.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Forum Structure Guide -->
        <div class="mt-8 bg-zinc-900 border border-zinc-800 rounded-lg p-6">
            <h3 class="text-lg font-bold text-white mb-4 flex items-center">
                <i class="fas fa-info-circle text-blue-400 mr-2"></i>
                Forum Structure Guide
            </h3>
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 text-sm">
                <div>
                    <div class="flex items-center mb-2">
                        <i class="fas fa-folder text-blue-400 mr-2"></i>
                        <span class="font-medium text-white">Categories</span>
                    </div>
                    <p class="text-zinc-400">Top-level forum categories that group related forums together.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <i class="fas fa-comments text-green-400 mr-2"></i>
                        <span class="font-medium text-white">Forums</span>
                    </div>
                    <p class="text-zinc-400">Mid-level forums under categories where topics are organized.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <i class="fas fa-comment-alt text-amber-400 mr-2"></i>
                        <span class="font-medium text-white">Subforums</span>
                    </div>
                    <p class="text-zinc-400">Lowest-level forums where specific discussions happen.</p>
                </div>
                <div>
                    <div class="flex items-center mb-2">
                        <i class="fas fa-server text-purple-400 mr-2"></i>
                        <span class="font-medium text-white">Server Forums</span>
                    </div>
                    <p class="text-zinc-400">Dedicated forums for specific game servers and their communities.</p>
                </div>
            </div>
            
            <!-- Visual Hierarchy Explanation -->
            <div class="mt-6 pt-4 border-t border-zinc-700">
                <h4 class="text-sm font-semibold text-white mb-3">Visual Forum Hierarchy</h4>
                <div class="bg-zinc-800 p-4 rounded-lg">
                    <div class="flex items-center text-blue-400 font-bold mb-2">
                        <i class="fas fa-folder mr-2"></i> Category (Example: "General Discussion")
                    </div>
                    <div class="ml-6 flex items-center text-green-400 mb-2">
                        <i class="fas fa-comments mr-2"></i> Forum (Example: "Community Events")
                    </div>
                    <div class="ml-12 flex items-center text-amber-400">
                        <i class="fas fa-comment-alt mr-2"></i> Subforum (Example: "Monthly Game Nights")
                    </div>
                </div>
                <p class="mt-3 text-zinc-400 text-xs">This three-level organization helps users navigate easily through different topics and discussions.</p>
            </div>
        </div>
    </div>
</div>
@endsection