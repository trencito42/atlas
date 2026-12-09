@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-12 px-6"
  x-data="cosmeticsStore()"
  x-init="init()">
  <div class="mb-8">
    <h1 class="text-3xl font-bold text-white mb-2 flex items-center gap-3">
      <i class="material-icons text-orange-400">shopping_bag</i>
      Cosmetics Marketplace
    </h1>
    <p class="text-zinc-400">Customize your profile with unique items and effects</p>
  </div>
  @if(session('status'))
    <div class="mb-4 p-3 bg-orange-500/20 border border-orange-500/40 text-orange-300 rounded">{{ session('status') }}</div>
  @endif
  @if($errors->any())
    <div class="mb-4 p-3 bg-red-500/20 border border-red-500/40 text-red-300 rounded">{{ $errors->first() }}</div>
  @endif
  <!-- Filters Bar -->
  <div class="bg-zinc-900/50 border border-zinc-800 rounded-2xl p-6 mb-8">
    <div class="mb-4">
      <h2 class="text-lg font-semibold text-white mb-3">Filters</h2>
      <div class="flex flex-wrap items-center gap-4">
        <div>
          <label class="block text-sm text-zinc-400 mb-2">Rarity</label>
          <div class="flex items-center gap-1 bg-zinc-800 border border-zinc-700 rounded-xl p-1">
            <button @click="rarity='all'" :class="btnTab(rarity==='all')">All</button>
            <button @click="rarity='common'" :class="btnTab(rarity==='common')">Common</button>
            <button @click="rarity='rare'" :class="btnTab(rarity==='rare')">Rare</button>
            <button @click="rarity='epic'" :class="btnTab(rarity==='epic')">Epic</button>
            <button @click="rarity='legendary'" :class="btnTab(rarity==='legendary')">Legendary</button>
          </div>
        </div>
        <div>
          <label class="block text-sm text-zinc-400 mb-2">Item Type</label>
          <div class="flex items-center gap-1 bg-zinc-800 border border-zinc-700 rounded-xl p-1">
            <button @click="type='all'" :class="btnTab(type==='all')">All Types</button>
            <button @click="type='avatar_frame'" :class="btnTab(type==='avatar_frame')">Frames</button>
            <button @click="type='profile_background'" :class="btnTab(type==='profile_background')">Backgrounds</button>
          </div>
        </div>
        <div class="ml-auto flex items-center text-sm text-zinc-500 bg-zinc-800/50 rounded-lg px-3 py-1.5">
          <i class="material-icons mr-1 text-sm">filter_list</i>
          <span x-text="filteredCount + ' items'"></span>
        </div>
      </div>
    </div>
  </div>

  <div class="grid sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6" x-cloak>
    @forelse($items as $it)
      @php
        $ownedItem   = in_array($it->id, $owned, true);
        $rarityColors = [
          'common'    => 'bg-zinc-700/40 text-zinc-300',
          'rare'      => 'bg-orange-500/20 text-orange-300 border-orange-500/40',
          'epic'      => 'bg-fuchsia-500/20 text-fuchsia-300 border-fuchsia-500/40',
          'legendary' => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
        ];
        $badgeClass = $rarityColors[$it->rarity] ?? 'bg-zinc-700/40 text-zinc-300';
        $equipped = auth()->check() && (auth()->user()->equippedCosmetic($it->type)?->id === $it->id);
      @endphp
   <div class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5 flex flex-col relative overflow-hidden group"
     x-show="showItem({ id: {{ $it->id }}, rarity: '{{ $it->rarity }}', type: '{{ $it->type }}' })">
        @if($equipped)
          <div class="absolute top-2 right-2 text-[10px] tracking-wide bg-orange-500/25 text-orange-300 border border-orange-500/40 px-2 py-0.5 rounded-full flex items-center gap-1">
            <span class="material-icons !text-xs">check_circle</span> EQUIPPED
          </div>
        @endif
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-white font-semibold text-lg leading-tight pr-2">{{ $it->name }}</h2>
          <span class="text-[10px] px-2 py-1 rounded border {{ $badgeClass }} uppercase tracking-wide">{{ $it->rarity }}</span>
        </div>
        <p class="text-zinc-500 text-[11px] mb-3 font-mono">Type: {{ str_replace('_',' ', $it->type) }}</p>
        <div class="flex-1 flex items-center justify-center py-3 mb-4">
          @if($it->type === 'avatar_frame')
            @auth
                <div class="preview-avatar relative inline-block">
                    @if($ownedItem || $equipped)
                        <div class="relative">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-16 h-16 rounded-xl">
                            <div class="pointer-events-none absolute inset-0 {{ $it->value }}" style="{{ $it->metadata && isset($it->metadata['style']) ? $it->metadata['style'] : '' }}"></div>
                        </div>
                    @else
                        <span class="relative inline-block rounded-xl p-[3px] bg-gradient-to-br from-zinc-600 to-zinc-700">
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-16 h-16 rounded-xl">
                        </span>
                    @endif
                </div>
            @else
                <div class="text-xs text-zinc-600">Login to preview</div>
            @endauth
          @elseif($it->type === 'profile_background')
            <div class="w-full h-24 rounded-lg overflow-hidden relative">
                @if(!empty($it->image_path))
                    <img src="{{ $it->image_path }}" alt="{{ $it->name }}" class="absolute inset-0 w-full h-full object-cover">
                @endif
                <div class="absolute inset-0 w-full h-full" 
                     style="{{ $it->metadata && isset($it->metadata['style']) ? $it->metadata['style'] : 'background: linear-gradient(to bottom right, #3b3b3b30, #26262630);' }}">
                </div>
                <div class="absolute inset-0 flex items-center justify-center">
                    <span class="text-[10px] bg-black/60 px-2 py-1 rounded text-white">Background Preview</span>
                </div>
            </div>
          @else
            <div class="w-full h-20 rounded-lg border border-dashed border-zinc-700 flex items-center justify-center text-[10px] text-zinc-500">No Preview</div>
          @endif
        </div>
        <div class="mt-auto flex items-center justify-between pt-2">
          @auth
            @if($equipped)
              <form method="POST" action="{{ route('cosmetics.unequip', $it) }}" class="inline" @submit.prevent="action($el)">@csrf
                <button class="px-3 py-1 text-[10px] bg-amber-500/20 text-amber-300 border border-amber-500/30 rounded hover:bg-amber-500/30">Unequip</button>
              </form>
            @else
              <form method="POST" action="{{ route('cosmetics.equip', $it) }}" class="inline" @submit.prevent="action($el)">@csrf
                <button class="px-3 py-1 text-[10px] bg-orange-500/20 text-orange-300 border border-orange-500/30 rounded hover:bg-orange-500/30">{{ $ownedItem ? 'Equip' : ($it->price > 0 ? 'Buy' : 'Claim') }}</button>
              </form>
            @endif
          @else
            <a href="{{ route('login') }}" class="text-[10px] text-orange-400 hover:text-orange-300">Login to claim</a>
          @endauth
          <span class="text-[10px] text-zinc-500 tracking-wide uppercase">{{ $it->price }} coins</span>
        </div>
      </div>
    @empty
      <div class="col-span-full text-center text-zinc-400">No cosmetics available yet.</div>
    @endforelse
  </div>
  <!-- Toast -->
  <div x-show="toast.show" x-transition class="fixed bottom-6 right-6 bg-zinc-900/95 border border-zinc-700 rounded-xl px-4 py-3 shadow-2xl flex items-center gap-2 text-sm text-zinc-200">
    <span class="material-icons text-orange-400" x-show="toast.type==='success'">check_circle</span>
    <span class="material-icons text-amber-400" x-show="toast.type==='info'">info</span>
    <span x-text="toast.message"></span>
  </div>
</div>
@endsection

@push('scripts')
<script>
function cosmeticsStore(){
  return {
    rarity:'all', type:'all', filteredCount:0,
    toast:{show:false,type:'success',message:''},
    btnTab(active){ return 'px-3 py-1 rounded-lg text-[11px] font-semibold transition ' + (active ? 'bg-orange-500/30 text-orange-200' : 'text-zinc-400 hover:text-white hover:bg-zinc-800'); },
    showItem(it){
      const okR = this.rarity==='all'|| it.rarity===this.rarity; const okT = this.type==='all'|| it.type===this.type; const visible = okR && okT; if(visible) this.filteredCount++; return visible;
    },
    action(form){ const f=form.closest('form'); if(!f) return; fetch(f.action,{method:'POST',headers:{'X-CSRF-TOKEN':f.querySelector('input[name=_token]').value,'Accept':'application/json'}}).then(r=>r.ok?r.json():r.text()).then(()=>{this.flash('Updated'); window.location.reload();}).catch(()=>this.flash('Action complete','info')); },
    flash(msg,type='success'){ this.toast={show:true,type,message:msg}; setTimeout(()=>this.toast.show=false,2500); },
    init(){ this.filteredCount = 0; }
  }
}
</script>
@endpush
