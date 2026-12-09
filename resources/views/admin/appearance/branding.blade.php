@extends('admin.layouts.app')

@section('title', 'Branding')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Branding</h1>
        <p class="mt-1 text-sm text-acp-muted">How your community names and presents itself. These settings live in the database: no file edits are needed, and theme changes do not touch them.</p>
    </div>

    <form method="POST" action="{{ route('admin.appearance.branding.update') }}" enctype="multipart/form-data" data-dirty-guard class="space-y-6">
        @csrf
        @method('PUT')

        <section class="acp-card" aria-labelledby="identity-heading">
            <div class="acp-card-header"><h2 id="identity-heading" class="acp-card-title">Identity</h2></div>
            <div class="acp-card-body grid gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="acp-label">Community name</label>
                    <input id="name" name="name" class="acp-input" required maxlength="80" value="{{ old('name', $values['community.name']) }}">
                    @error('name')<p class="acp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tagline" class="acp-label">Tagline <span class="text-acp-muted">(optional)</span></label>
                    <input id="tagline" name="tagline" class="acp-input" maxlength="160" value="{{ old('tagline', $values['community.tagline']) }}">
                    <p class="acp-help">Shown on the home page and in the app manifest.</p>
                </div>
                <div class="md:col-span-2">
                    <label for="description" class="acp-label">Description <span class="text-acp-muted">(optional)</span></label>
                    <textarea id="description" name="description" rows="3" class="acp-input" maxlength="500">{{ old('description', $values['community.description']) }}</textarea>
                    <p class="acp-help">Used for search engines and link previews.</p>
                </div>
                <div>
                    <label for="support_email" class="acp-label">Support e-mail <span class="text-acp-muted">(optional)</span></label>
                    <input id="support_email" type="email" name="support_email" class="acp-input" value="{{ old('support_email', $values['community.support_email']) }}">
                    @error('support_email')<p class="acp-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="locale" class="acp-label">Default language</label>
                    <select id="locale" name="locale" class="acp-input">
                        @foreach ($locales as $code => $label)
                            <option value="{{ $code }}" @selected(old('locale', $values['community.locale']) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="flex items-center gap-2.5 text-sm">
                        <input type="hidden" name="show_powered_by" value="0">
                        <input type="checkbox" name="show_powered_by" value="1" class="rounded border-acp-border bg-acp-bg text-acp-accent focus:ring-acp-accent" @checked(old('show_powered_by', $values['community.show_powered_by']))>
                        Show "Powered by {{ config('product.platform.name') }}" in the footer
                    </label>
                </div>
            </div>
        </section>

        <section class="acp-card" aria-labelledby="images-heading">
            <div class="acp-card-header"><h2 id="images-heading" class="acp-card-title">Images</h2><span class="text-xs text-acp-muted">PNG, JPG or WebP · SVG is not accepted for security reasons</span></div>
            <div class="acp-card-body grid gap-6 md:grid-cols-3">
                @foreach ([
                    'logo' => ['Logo', $community->logoUrl(), 'Up to 2 MB and 2000×2000 px. Transparent PNG works best.'],
                    'favicon' => ['Favicon', $values['community.favicon'] ? $community->faviconUrl() : null, 'PNG or ICO, at least 64×64 px.'],
                    'social_image' => ['Link preview image', $community->socialImageUrl(), 'Shown when links are shared. 1200×630 px recommended.'],
                ] as $field => [$label, $url, $help])
                    <div>
                        <span class="acp-label">{{ $label }}</span>
                        <div class="mb-3 flex h-24 items-center justify-center rounded-lg border border-dashed border-acp-border bg-acp-bg">
                            @if ($url)
                                <img src="{{ $url }}" alt="Current {{ strtolower($label) }}" class="max-h-20 max-w-[90%] object-contain">
                            @else
                                <span class="text-xs text-acp-muted">Not set</span>
                            @endif
                        </div>
                        <input type="file" name="{{ $field }}" id="{{ $field }}" aria-label="Upload {{ strtolower($label) }}"
                               accept="{{ $field === 'favicon' ? '.png,.ico' : '.png,.jpg,.jpeg,.webp' }}"
                               class="block w-full text-xs text-acp-muted file:mr-3 file:rounded-md file:border-0 file:bg-acp-raised file:px-3 file:py-1.5 file:text-acp-text">
                        <p class="acp-help">{{ $help }}</p>
                        @error($field)<p class="acp-error">{{ $message }}</p>@enderror
                        @if ($url)
                            <label class="mt-2 flex items-center gap-2 text-xs text-acp-muted">
                                <input type="checkbox" name="remove_{{ $field }}" value="1" class="rounded border-acp-border bg-acp-bg text-acp-danger"> Remove
                            </label>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('admin.appearance.branding') }}" class="acp-btn-ghost">Cancel</a>
            <button type="submit" class="acp-btn-primary"><span class="material-icons">save</span>Save branding</button>
        </div>
    </form>
@endsection
