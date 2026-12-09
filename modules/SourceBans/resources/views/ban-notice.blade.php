{{-- Game-server ban banner set at login by CheckSourcebansOnLogin. --}}
            @if(session()->has('sourcebans.ban_notice'))
                @php $ban = session('sourcebans.ban_notice'); @endphp
                <div class="bg-rose-600/10 border-b border-rose-700/40">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 flex items-start md:items-center justify-between gap-4">
                        <div class="text-sm text-rose-300">
                            <strong class="text-rose-400">You are currently banned on our servers.</strong>
                            Reason: <span class="text-white">{{ $ban['reason'] ?? 'N/A' }}</span>
                            @if(($ban['ends'] ?? 0) === 0)
                                &middot; <span class="text-rose-400">Permanent</span>
                            @else
                                &middot; Expires: <span class="text-white">{{ \Carbon\Carbon::createFromTimestamp($ban['ends'])->diffForHumans() }}</span>
                            @endif
                        </div>
                        <a href="{{ route('appeals.create', ['bid' => $ban['bid'] ?? null]) }}" class="shrink-0 inline-flex items-center px-3 py-1.5 rounded bg-rose-600 text-white text-sm hover:bg-rose-500">Appeal Ban</a>
                    </div>
                </div>
            @endif
