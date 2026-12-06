<?php

use App\Services\DesignService;
use App\Models\Setting;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    // Logos
    public string $logo_nav = '/img/mdhlogo.gif';
    public string $logo_favicon = '/img/mdhlogo.gif';
    public string $logo_footer_path = '';
    public $logo_nav_file;
    public $logo_favicon_file;
    public $logo_footer_file;

    // Navbar
    public string $nav_bg = '#0d0d0d';
    public string $nav_border = '#4A0803';
    public string $nav_link = '#a1a1aa';
    public string $nav_link_hover = '#ffffff';
    public string $nav_active_bg = '#33100b';
    public string $nav_active_text = '#ffffff';
    public string $nav_accent = '#B81D13';

    // Ticker
    public bool $ticker_enabled = true;
    public string $ticker_bg = '#1c0503';
    public string $ticker_border = '#4A0803';
    public bool $ticker_onair = true;
    public bool $ticker_upnext = true;
    public bool $ticker_time = true;
    public bool $ticker_tagline = true;
    public string $ticker_custom = '';

    // Footer
    public bool $footer_enabled = true;
    public string $footer_bg_top = '#82150D';
    public string $footer_bg_bottom = '#460904';
    public string $footer_copyright = '';
    public bool $footer_listen = true;
    public bool $footer_map = true;
    public bool $footer_social = true;
    public bool $footer_donation = true;

    public array $listenLinks = [];
    public string $map_html = '';
    public array $socialItems = [];
    public string $donate_url = '';
    public string $donate_label = 'DONATE';
    public string $donate_from = '#e52d27';
    public string $donate_to = '#8e0e00';

    // Palette
    public string $palette = 'crimson';
    public string $accent_color = '';

    public array $palettes = [];

    public function mount(DesignService $design): void
    {
        $this->palettes = collect(DesignService::PALETTES)->map(fn ($p, $k) => ['key' => $k, 'label' => $p['label']])->values()->all();

        $get = fn (string $key, mixed $default = '') => Setting::get($key, $default);

        $this->logo_nav = $get('logo_nav', '/img/mdhlogo.gif');
        $this->logo_favicon = $get('logo_favicon', '/img/mdhlogo.gif');
        $this->logo_footer_path = $get('logo_footer', '');

        $this->nav_bg = $get('nav_bg', '#0d0d0d');
        $this->nav_border = $get('nav_border', '#4A0803');
        $this->nav_link = $get('nav_link', '#a1a1aa');
        $this->nav_link_hover = $get('nav_link_hover', '#ffffff');
        $this->nav_active_bg = $get('nav_active_bg', '#33100b');
        $this->nav_active_text = $get('nav_active_text', '#ffffff');
        $this->nav_accent = $get('nav_accent', '#B81D13');

        $this->ticker_enabled = (bool) $get('ticker_enabled', true);
        $this->ticker_bg = $get('ticker_bg', '#1c0503');
        $this->ticker_border = $get('ticker_border', '#4A0803');
        $this->ticker_onair = (bool) $get('ticker_onair', true);
        $this->ticker_upnext = (bool) $get('ticker_upnext', true);
        $this->ticker_time = (bool) $get('ticker_time', true);
        $this->ticker_tagline = (bool) $get('ticker_tagline', true);
        $this->ticker_custom = (string) $get('ticker_custom', '');

        $this->footer_enabled = (bool) $get('footer_enabled', true);
        $this->footer_bg_top = $get('footer_bg_top', '#82150D');
        $this->footer_bg_bottom = $get('footer_bg_bottom', '#460904');
        $this->footer_copyright = $get('footer_copyright', '');
        $this->footer_listen = (bool) $get('footer_listen', true);
        $this->footer_map = (bool) $get('footer_map', true);
        $this->footer_social = (bool) $get('footer_social', true);
        $this->footer_donation = (bool) $get('footer_donation', true);

        $this->listenLinks = $design->listenLinks();
        $this->map_html = $design->mapHtml();
        $this->socialItems = array_map(fn ($s) => [
            'label' => $s['label'] ?? '',
            'sub' => $s['sub'] ?? '',
            'url' => $s['url'] ?? '',
            'bg' => $s['bg'] ?? '#1a1a1a',
        ], $design->socialItems());

        $d = $design->donate();
        $this->donate_url = $d['url'];
        $this->donate_label = $d['label'];
        $this->donate_from = $d['from'];
        $this->donate_to = $d['to'];

        $this->palette = $design->paletteKey();
        $this->accent_color = $get('accent_color', '');
    }

    public function updatedLogoNavFile(): void
    {
        $this->storeLogo('logo_nav_file', 'logo_nav');
    }

    public function updatedLogoFaviconFile(): void
    {
        $this->storeLogo('logo_favicon_file', 'logo_favicon');
    }

    public function updatedLogoFooterFile(): void
    {
        $this->storeLogo('logo_footer_file', 'logo_footer_path');
    }

    private function storeLogo(string $prop, string $target): void
    {
        $this->validateOnly($prop, [$prop => 'image|mimes:png,jpg,jpeg,gif,webp,svg|max:2048']);

        $path = $this->{$prop}->store('design', 'public');
        $this->{$target} = '/storage/'.$path;
        $this->{$prop} = null;
    }

    public function addListenLink(): void
    {
        $this->listenLinks[] = ['label' => '', 'url' => ''];
    }

    public function removeListenLink(int $i): void
    {
        unset($this->listenLinks[$i]);
        $this->listenLinks = array_values($this->listenLinks);
    }

    public function moveListenLink(int $i, int $dir): void
    {
        $this->moveItem($this->listenLinks, $i, $dir);
    }

    public function addSocialItem(): void
    {
        $this->socialItems[] = ['label' => '', 'sub' => '', 'url' => '', 'bg' => '#1a1a1a'];
    }

    public function removeSocialItem(int $i): void
    {
        unset($this->socialItems[$i]);
        $this->socialItems = array_values($this->socialItems);
    }

    public function moveSocialItem(int $i, int $dir): void
    {
        $this->moveItem($this->socialItems, $i, $dir);
    }

    private function moveItem(array &$items, int $i, int $dir): void
    {
        $j = $i + $dir;
        if ($j < 0 || $j >= count($items)) {
            return;
        }
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
    }

    public function save(): void
    {
        $put = fn (string $key, mixed $value) => Setting::put($key, $value, 'design');

        $put('logo_nav', $this->logo_nav);
        $put('logo_favicon', $this->logo_favicon);
        $put('logo_footer', $this->logo_footer_path);

        foreach (['nav_bg', 'nav_border', 'nav_link', 'nav_link_hover', 'nav_active_bg', 'nav_active_text', 'nav_accent'] as $k) {
            $put($k, $this->{$k});
        }

        $put('ticker_enabled', $this->ticker_enabled);
        $put('ticker_bg', $this->ticker_bg);
        $put('ticker_border', $this->ticker_border);
        $put('ticker_onair', $this->ticker_onair);
        $put('ticker_upnext', $this->ticker_upnext);
        $put('ticker_time', $this->ticker_time);
        $put('ticker_tagline', $this->ticker_tagline);
        $put('ticker_custom', $this->ticker_custom);

        $put('footer_enabled', $this->footer_enabled);
        $put('footer_bg_top', $this->footer_bg_top);
        $put('footer_bg_bottom', $this->footer_bg_bottom);
        $put('footer_copyright', $this->footer_copyright);
        $put('footer_listen', $this->footer_listen);
        $put('footer_map', $this->footer_map);
        $put('footer_social', $this->footer_social);
        $put('footer_donation', $this->footer_donation);

        $put('footer_listen_links', array_values(array_filter($this->listenLinks, fn ($l) => filled($l['label'] ?? '') && filled($l['url'] ?? ''))));
        $put('footer_map_html', $this->map_html);
        $put('footer_social_items', array_values(array_filter($this->socialItems, fn ($s) => filled($s['label'] ?? '') && filled($s['url'] ?? ''))));
        $put('footer_donate', [
            'url' => $this->donate_url,
            'label' => $this->donate_label,
            'from' => $this->donate_from,
            'to' => $this->donate_to,
        ]);

        $put('palette', $this->palette);
        $put('accent_color', $this->accent_color);

        $this->dispatch('toast', message: 'Design settings saved.');
        $this->dispatch('design-saved');
    }
};
?>

<div x-on:design-saved.window="setTimeout(() => window.location.reload(), 500)">
    @include('partials.page-header', [
        'title' => 'Site Design',
        'subtitle' => 'Logos, navigation, ticker, footer and colour palette — applied site-wide.',
        'crumb' => 'Admin > Design',
    ])

    <div class="mx-auto max-w-6xl px-4 pb-16 pt-8 sm:px-6 lg:px-8">
        <form wire:submit="save" class="grid gap-6 lg:grid-cols-2">

            {{-- Logos --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Logos &amp; Favicon</h2>
                <p class="mt-1 text-xs text-zinc-500">Upload an image or enter a path/URL. Bundled assets live in <code>/img/</code> (e.g. <code>/img/mdhlogo.gif</code>). Uploads are stored in <code>/storage/design/</code>.</p>
                <div class="mt-4 space-y-4">
                    @foreach ([
                        'logo_nav' => 'Navbar logo',
                        'logo_favicon' => 'Favicon',
                        'logo_footer_path' => 'Footer logo (optional)',
                    ] as $prop => $label)
                        <div>
                            <label class="label">{{ $label }}</label>
                            <div class="flex items-center gap-3">
                                @if ($this->{$prop})
                                    <img src="{{ $this->{$prop} }}" alt="" class="h-10 w-10 rounded border border-ink-600 bg-ink-800 object-contain" />
                                @endif
                                <input wire:model="{{ $prop }}_file" type="file" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml" class="block w-full text-xs text-zinc-400 file:mr-3 file:rounded file:border-0 file:bg-neon-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-neon-500" />
                            </div>
                            <input wire:model="{{ $prop }}" class="input mt-2 font-mono text-xs" placeholder="/img/mdhlogo.gif" />
                            <p wire:loading wire:target="{{ $prop }}_file" class="mt-1 text-[11px] text-neon-400">Uploading…</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Navbar --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Header / Navbar</h2>
                <div class="mt-4 grid grid-cols-2 gap-3">
                    <div><label class="label">Background</label><input wire:model="nav_bg" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Border</label><input wire:model="nav_border" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Link colour</label><input wire:model="nav_link" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Link hover</label><input wire:model="nav_link_hover" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Active bg</label><input wire:model="nav_active_bg" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Active text</label><input wire:model="nav_active_text" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Active accent</label><input wire:model="nav_accent" type="color" class="input !h-10 !p-1" /></div>
                </div>
            </div>

            {{-- Ticker --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">On-Air Ticker</h2>
                <label class="mt-3 flex items-center gap-2 text-sm text-zinc-300">
                    <input wire:model="ticker_enabled" type="checkbox" class="h-4 w-4 accent-[#B81D13]" /> Show ticker strip
                </label>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div><label class="label">Background</label><input wire:model="ticker_bg" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Border</label><input wire:model="ticker_border" type="color" class="input !h-10 !p-1" /></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-xs text-zinc-400">
                    <label class="flex items-center gap-2"><input wire:model="ticker_onair" type="checkbox" class="accent-[#B81D13]" /> On Air item</label>
                    <label class="flex items-center gap-2"><input wire:model="ticker_upnext" type="checkbox" class="accent-[#B81D13]" /> Up Next item</label>
                    <label class="flex items-center gap-2"><input wire:model="ticker_time" type="checkbox" class="accent-[#B81D13]" /> Station time</label>
                    <label class="flex items-center gap-2"><input wire:model="ticker_tagline" type="checkbox" class="accent-[#B81D13]" /> Tagline</label>
                </div>
                <div class="mt-4">
                    <label class="label">Custom ticker item (optional)</label>
                    <input wire:model="ticker_custom" class="input" placeholder="Text or full URL — e.g. https://movedahouse.com/shop" />
                    <p class="mt-1 text-[11px] text-zinc-600">If the value is a URL it renders as a link; otherwise plain scrolling text.</p>
                </div>
            </div>

            {{-- Palette --}}
            <div class="card p-5">
                <h2 class="font-display text-lg font-bold text-white">Colour Palette</h2>
                <p class="mt-1 text-xs text-zinc-500">Presets re-theme every token-based colour (buttons, cards, badges, accents). Branded hero art keeps its own colours.</p>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="label">Palette preset</label>
                        <select wire:model.live="palette" class="input">
                            @foreach ($palettes as $p)
                                <option value="{{ $p['key'] }}">{{ $p['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Custom accent (optional — overrides preset)</label>
                        <div class="flex items-center gap-2">
                            <input wire:model="accent_color" type="color" class="input !h-10 w-16 !p-1" />
                            <input wire:model="accent_color" class="input font-mono text-xs" placeholder="#B81D13" />
                        </div>
                        <p class="mt-1 text-[11px] text-zinc-600">Clear the hex field to return to the preset accent.</p>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="card p-5 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-lg font-bold text-white">Footer</h2>
                    <label class="flex items-center gap-2 text-sm text-zinc-300">
                        <input wire:model="footer_enabled" type="checkbox" class="h-4 w-4 accent-[#B81D13]" /> Show footer site-wide
                    </label>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div><label class="label">Widget band bg</label><input wire:model="footer_bg_top" type="color" class="input !h-10 !p-1" /></div>
                    <div><label class="label">Copyright strip bg</label><input wire:model="footer_bg_bottom" type="color" class="input !h-10 !p-1" /></div>
                    <div class="sm:col-span-2">
                        <label class="label">Copyright text</label>
                        <input wire:model="footer_copyright" class="input" placeholder="Leave blank for the default non-profit line" />
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 text-xs text-zinc-400 sm:grid-cols-4">
                    <label class="flex items-center gap-2"><input wire:model="footer_listen" type="checkbox" class="accent-[#B81D13]" /> Listen Links column</label>
                    <label class="flex items-center gap-2"><input wire:model="footer_map" type="checkbox" class="accent-[#B81D13]" /> Listener Map column</label>
                    <label class="flex items-center gap-2"><input wire:model="footer_social" type="checkbox" class="accent-[#B81D13]" /> Social badges column</label>
                    <label class="flex items-center gap-2"><input wire:model="footer_donation" type="checkbox" class="accent-[#B81D13]" /> Donation column</label>
                </div>

                {{-- 4.1 Listen Links --}}
                <div class="mt-6 border-t border-ink-700 pt-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-zinc-200">Listen Links</h3>
                        <button type="button" wire:click="addListenLink" class="text-xs font-semibold text-neon-400 hover:text-neon-300">+ Add link</button>
                    </div>
                    <div class="mt-3 space-y-2">
                        @foreach ($listenLinks as $i => $link)
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-center text-xs text-zinc-600">{{ $i + 1 }}</span>
                                <input wire:model="listenLinks.{{ $i }}.label" class="input !py-1.5 text-xs" placeholder="Label" />
                                <input wire:model="listenLinks.{{ $i }}.url" class="input !py-1.5 font-mono text-xs" placeholder="https://…" />
                                <button type="button" wire:click="moveListenLink({{ $i }}, -1)" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-zinc-400 hover:text-white" title="Move up">↑</button>
                                <button type="button" wire:click="moveListenLink({{ $i }}, 1)" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-zinc-400 hover:text-white" title="Move down">↓</button>
                                <button type="button" wire:click="removeListenLink({{ $i }})" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-red-400 hover:text-red-300" title="Remove">✕</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4.2 Listener Map --}}
                <div class="mt-6 border-t border-ink-700 pt-5">
                    <h3 class="text-sm font-semibold text-zinc-200">Listener Map — custom HTML</h3>
                    <p class="mt-1 text-xs text-zinc-500">Raw HTML rendered inside the map frame (iframe + pin overlays). The current working markup is prefilled below.</p>
                    <textarea wire:model="map_html" rows="20" class="input mt-3 font-mono text-[11px] leading-relaxed" spellcheck="false"></textarea>
                </div>

                {{-- 4.3 Social badges --}}
                <div class="mt-6 border-t border-ink-700 pt-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-zinc-200">Social Badges</h3>
                        <button type="button" wire:click="addSocialItem" class="text-xs font-semibold text-neon-400 hover:text-neon-300">+ Add badge</button>
                    </div>
                    <div class="mt-3 space-y-2">
                        @foreach ($socialItems as $i => $item)
                            <div class="flex items-center gap-2">
                                <span class="w-6 text-center text-xs text-zinc-600">{{ $i + 1 }}</span>
                                <input wire:model="socialItems.{{ $i }}.label" class="input !py-1.5 text-xs" placeholder="Label" />
                                <input wire:model="socialItems.{{ $i }}.sub" class="input !w-20 !py-1.5 text-xs" placeholder="Sub" />
                                <input wire:model="socialItems.{{ $i }}.url" class="input !py-1.5 font-mono text-xs" placeholder="https://…" />
                                <input wire:model="socialItems.{{ $i }}.bg" type="color" class="input !h-9 w-12 !p-0.5" title="Badge colour" />
                                <button type="button" wire:click="moveSocialItem({{ $i }}, -1)" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-zinc-400 hover:text-white" title="Move up">↑</button>
                                <button type="button" wire:click="moveSocialItem({{ $i }}, 1)" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-zinc-400 hover:text-white" title="Move down">↓</button>
                                <button type="button" wire:click="removeSocialItem({{ $i }})" class="rounded border border-ink-600 px-1.5 py-1 text-xs text-red-400 hover:text-red-300" title="Remove">✕</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- 4.4 Donation --}}
                <div class="mt-6 border-t border-ink-700 pt-5">
                    <h3 class="text-sm font-semibold text-zinc-200">Donation</h3>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div><label class="label">Donation URL</label><input wire:model="donate_url" class="input font-mono text-xs" /></div>
                        <div><label class="label">Button label</label><input wire:model="donate_label" class="input" placeholder="DONATE" /></div>
                        <div><label class="label">Button gradient — top</label><input wire:model="donate_from" type="color" class="input !h-10 !p-1" /></div>
                        <div><label class="label">Button gradient — bottom</label><input wire:model="donate_to" type="color" class="input !h-10 !p-1" /></div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-2">
                <button class="btn-primary w-full !py-3">Save Design Settings</button>
            </div>
        </form>
    </div>
</div>
