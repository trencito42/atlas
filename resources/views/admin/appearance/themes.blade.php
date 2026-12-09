@extends('admin.layouts.app')

@section('title', 'Themes')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Themes</h1>
            <p class="mt-1 max-w-2xl text-sm text-acp-muted">
                Themes change how the community looks: colours, corner radius and typography. They contain no code,
                so switching never changes features or data, and the Admin CP always keeps its own design.
            </p>
        </div>
    </div>

    @if ($fallingBack)
        <div class="acp-alert-warning mb-6" role="alert">
            <span class="material-icons">warning</span>
            <div>The selected theme <strong>{{ $activeId }}</strong> is missing, invalid or incompatible. Visitors currently see the default theme.</div>
        </div>
    @endif

    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($themes as $theme)
            @php $isActive = $theme->id === $activeId && ! $fallingBack; @endphp
            <article class="acp-card flex flex-col overflow-hidden {{ $isActive ? 'ring-2 ring-acp-accent' : '' }}" aria-labelledby="theme-{{ $theme->id }}">
                <div class="flex h-28 items-stretch gap-0" aria-hidden="true">
                    @foreach ($theme->variants as $variantName => $variant)
                        @php $sw = $theme->swatches($variantName); @endphp
                        <div class="flex flex-1 flex-col justify-between p-3" style="background: rgb({{ $sw['canvas'] ?? '255 255 255' }})">
                            <div class="rounded-md p-2 text-[11px] font-semibold" style="background: rgb({{ $sw['surface'] ?? '255 255 255' }}); color: rgb({{ $sw['ink'] ?? '0 0 0' }})">
                                Aa · {{ ucfirst($variantName) }}
                                <div class="mt-1 h-1.5 w-2/3 rounded" style="background: rgb({{ $sw['muted'] ?? '128 128 128' }})"></div>
                            </div>
                            <div class="flex gap-1">
                                <span class="h-4 w-8 rounded-full" style="background: rgb({{ $sw['accent'] ?? '0 0 0' }})"></span>
                                @isset($sw['highlight'])<span class="h-4 w-4 rounded-full" style="background: rgb({{ $sw['highlight'] }})"></span>@endisset
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="acp-card-body flex flex-1 flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <h2 id="theme-{{ $theme->id }}" class="font-semibold">{{ $theme->name }}</h2>
                        <div class="flex gap-1">
                            @if ($isActive)<span class="acp-badge-success">Active</span>@endif
                            @if ($previewing === $theme->id)<span class="acp-badge-accent">Previewing</span>@endif
                        </div>
                    </div>
                    <p class="mt-0.5 text-xs text-acp-muted">v{{ $theme->version }}@if ($theme->author) · {{ $theme->author }}@endif · {{ $theme->bundled ? 'Bundled' : 'Installed' }} · {{ implode(' + ', array_map('ucfirst', array_keys($theme->variants))) }}</p>
                    @if ($theme->description)<p class="mt-2 text-sm text-acp-muted">{{ $theme->description }}</p>@endif

                    @if (! $theme->compatible && $theme->errors === [])
                        <p class="acp-alert-warning mt-3 text-xs">Requires platform {{ $theme->requires }}; this installation is {{ $platformVersion }}.</p>
                    @endif
                    @if ($theme->errors)
                        <div class="acp-alert-danger mt-3 text-xs" role="alert">
                            <ul class="list-inside list-disc">@foreach ($theme->errors as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <div class="mt-auto flex flex-wrap gap-2 pt-4">
                        @if ($theme->isUsable())
                            @unless ($isActive)
                                <form method="POST" action="{{ route('admin.appearance.themes.activate', $theme->id) }}" data-confirm="Switch every visitor to {{ $theme->name }}?">@csrf
                                    <button class="acp-btn-primary"><span class="material-icons">check</span>Activate</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('admin.appearance.themes.preview', $theme->id) }}">@csrf
                                <button class="acp-btn-secondary"><span class="material-icons">visibility</span>Preview</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <section class="acp-card mt-8">
        <div class="acp-card-header"><h2 class="acp-card-title">Installing a theme</h2></div>
        <div class="acp-card-body space-y-2 text-sm text-acp-muted">
            <p>Copy the theme folder (with its <code class="text-acp-text">theme.json</code>) into <code class="text-acp-text">{{ str_replace(base_path().DIRECTORY_SEPARATOR, '', config('platform.themes_path')) }}</code>. It appears here after a page reload.</p>
            <p>Themes are validated before they can be used: unknown tokens, invalid colours or an incompatible platform version block activation. If an active theme later breaks, visitors automatically get the default theme.</p>
            <p>Members can choose the light or dark variant in their profile when the theme offers both.</p>
        </div>
    </section>
@endsection
