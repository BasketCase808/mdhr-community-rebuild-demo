<?php

namespace App\Services;

use App\Models\Setting;

class DesignService
{
    /**
     * Named palettes. Each defines the ink/neon/pulse token ramps that the
     * Tailwind utilities (bg-neon-500, text-ink-700, …) resolve through.
     */
    public const PALETTES = [
        'crimson' => [
            'label' => 'Crimson (default)',
            'ink' => ['950' => '#0b0b0b', '900' => '#121212', '850' => '#171717', '800' => '#1e1e1e', '700' => '#2a2a2a', '600' => '#3d3d3d', '500' => '#525252'],
            'neon' => ['300' => '#ff8a80', '400' => '#ff5a4d', '500' => '#e02a1e', '600' => '#b81d13'],
            'pulse' => ['400' => '#a31209', '500' => '#5a0a04'],
        ],
        'cyan' => [
            'label' => 'Neon Cyan',
            'ink' => ['950' => '#07070a', '900' => '#0c0c11', '850' => '#101017', '800' => '#16161f', '700' => '#1f1f2b', '600' => '#2c2c3d', '500' => '#3d3d52'],
            'neon' => ['300' => '#7df9ff', '400' => '#22e5ff', '500' => '#00c8e0', '600' => '#0090a8'],
            'pulse' => ['400' => '#ff3df0', '500' => '#e600e0'],
        ],
        'emerald' => [
            'label' => 'Emerald',
            'ink' => ['950' => '#071008', '900' => '#0d1a10', '850' => '#122016', '800' => '#182b1d', '700' => '#203a28', '600' => '#2c4f36', '500' => '#3d6549'],
            'neon' => ['300' => '#6ee7b7', '400' => '#34d399', '500' => '#10b981', '600' => '#059669'],
            'pulse' => ['400' => '#065f46', '500' => '#022c22'],
        ],
        'violet' => [
            'label' => 'Ultraviolet',
            'ink' => ['950' => '#0a0714', '900' => '#120c20', '850' => '#171130', '800' => '#1f1840', '700' => '#2a2254', '600' => '#3a2f6e', '500' => '#4d3f8f'],
            'neon' => ['300' => '#c4b5fd', '400' => '#a78bfa', '500' => '#8b5cf6', '600' => '#7c3aed'],
            'pulse' => ['400' => '#4c1d95', '500' => '#2e1065'],
        ],
        'amber' => [
            'label' => 'Amber',
            'ink' => ['950' => '#100b05', '900' => '#1a130a', '850' => '#231a0e', '800' => '#2e2414', '700' => '#3d3018', '600' => '#4f3d20', '500' => '#664f2c'],
            'neon' => ['300' => '#fcd34d', '400' => '#fbbf24', '500' => '#f59e0b', '600' => '#d97706'],
            'pulse' => ['400' => '#78350f', '500' => '#451a03'],
        ],
    ];

    public function paletteKey(): string
    {
        $key = (string) Setting::get('palette', 'crimson');

        return isset(self::PALETTES[$key]) ? $key : 'crimson';
    }

    public function palette(): array
    {
        return self::PALETTES[$this->paletteKey()];
    }

    /**
     * All CSS custom properties the theme components reference.
     * Emitted inside :root on every page so settings take effect globally.
     */
    public function cssVariables(): string
    {
        $pal = $this->palette();
        $vars = [];

        foreach (['ink', 'neon', 'pulse'] as $family) {
            foreach ($pal[$family] as $step => $hex) {
                $vars[] = "--color-{$family}-{$step}: {$hex};";
            }
        }

        // Optional custom accent overrides the neon ramp.
        $accent = (string) Setting::get('accent_color', '');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $vars[] = '--color-neon-500: '.$accent.';';
            $vars[] = '--color-neon-400: '.$this->mix($accent, '#ffffff', 0.18).';';
            $vars[] = '--color-neon-600: '.$this->mix($accent, '#000000', 0.22).';';
            $vars[] = '--color-neon-300: '.$this->mix($accent, '#ffffff', 0.38).';';
        }

        // Navbar
        $vars[] = '--mdh-nav-bg: '.Setting::get('nav_bg', '#0d0d0d').';';
        $vars[] = '--mdh-nav-border: '.Setting::get('nav_border', '#4A0803').';';
        $vars[] = '--mdh-nav-link: '.Setting::get('nav_link', '#a1a1aa').';';
        $vars[] = '--mdh-nav-link-hover: '.Setting::get('nav_link_hover', '#ffffff').';';
        $vars[] = '--mdh-nav-active-bg: '.Setting::get('nav_active_bg', '#33100b').';';
        $vars[] = '--mdh-nav-active-text: '.Setting::get('nav_active_text', '#ffffff').';';
        $vars[] = '--mdh-nav-accent: '.Setting::get('nav_accent', '#B81D13').';';

        // Ticker
        $vars[] = '--mdh-ticker-bg: '.Setting::get('ticker_bg', '#1c0503').';';
        $vars[] = '--mdh-ticker-border: '.Setting::get('ticker_border', '#4A0803').';';

        // Footer
        $vars[] = '--mdh-footer-bg-top: '.Setting::get('footer_bg_top', '#82150D').';';
        $vars[] = '--mdh-footer-bg-bottom: '.Setting::get('footer_bg_bottom', '#460904').';';

        return ':root{'.implode('', $vars).'}';
    }

    public function logoNav(): string
    {
        return (string) Setting::get('logo_nav', '/img/mdhlogo.gif');
    }

    public function logoFavicon(): string
    {
        return (string) Setting::get('logo_favicon', '/img/mdhlogo.gif');
    }

    public function logoFooter(): string
    {
        return (string) Setting::get('logo_footer', '');
    }

    public function footerCopyright(): string
    {
        return (string) Setting::get('footer_copyright', 'MoveDaHouse is a advert free non-profit organisation – Established 16th July 2011 London U.K');
    }

    // ---- Footer column configuration ----

    public const DEFAULT_LISTEN_LINKS = [
        ['label' => 'Apple / Winamp', 'url' => 'https://control.internet-radio.com:2199/tunein/movedahouse.pls'],
        ['label' => 'MyTuner', 'url' => 'https://mytuner-radio.com/radio/movedahouse-458661/'],
        ['label' => 'Quicktime', 'url' => 'https://control.internet-radio.com:2199/tunein/movedahouse.qtl'],
        ['label' => 'Real Player', 'url' => 'https://control.internet-radio.com:2199/tunein/movedahouse.ram'],
        ['label' => 'VLC Player', 'url' => 'https://control.internet-radio.com:2199/tunein/movedahouse.pls'],
        ['label' => 'Windows Media Player', 'url' => 'https://control.internet-radio.com:2199/tunein/movedahouse.asx'],
    ];

    public const DEFAULT_SOCIAL_ITEMS = [
        ['label' => '𝕏 Post', 'sub' => '', 'url' => 'https://x.com/intent/tweet?original_referer=https%3A%2F%2Fwww.movedahouse.com%2F&ref_src=twsrc%5Etfw%7Ctwcamp%5Ebuttonembed%7Ctwterm%5Eshare%7Ctwgr%5E&text=MoveDaHouse%20%7C%20Underground%20House%20Music&url=https%3A%2F%2Fwww.movedahouse.com%2F', 'bg' => '#000000'],
        ['label' => 'f Share', 'sub' => '1.9K', 'url' => 'https://www.facebook.com/sharer/sharer.php?kid_directed_site=0&u=https%3A%2F%2Fwww.movedahouse.com%2F&display=popup&ref=plugin&src=share_button', 'bg' => '#1877F2'],
        ['label' => '▶ YouTube', 'sub' => '6K', 'url' => 'https://www.youtube.com/subscribe_embed?usegapi=1&channelid=UC4-5QXo-pV3bXrmKd-fdSBA&layout=default&count=default&origin=https%3A%2F%2Fwww.movedahouse.com', 'bg' => '#FF0000'],
        ['label' => 'M-XCLOUD', 'sub' => '', 'url' => 'https://www.mixcloud.com/movedahouse/', 'bg' => '#5000FF'],
        ['label' => 'KICK', 'sub' => '', 'url' => 'https://kick.com/movedahouse-tv', 'bg' => '#000000'],
        ['label' => 'twitch', 'sub' => '', 'url' => 'https://www.twitch.tv/movedahouse', 'bg' => '#6441A5'],
    ];

    public const DEFAULT_DONATE = [
        'url' => 'https://paypal.me/movedahouse?country.x=GB&locale.x=en_GB',
        'label' => 'DONATE',
        'from' => '#e52d27',
        'to' => '#8e0e00',
    ];

    /** Inner HTML rendered inside the listener-map frame (iframe + pin overlay). */
    public const DEFAULT_MAP_HTML = <<<'HTML'
<iframe
    src="https://www.google.com/maps?q=53.4809,-2.2374&z=3&output=embed"
    title="Worldwide Listener Map"
    class="absolute inset-0 h-full w-full border-0"
    loading="lazy"
    referrerpolicy="no-referrer-when-downgrade"
    allowfullscreen
></iframe>
<span class="pointer-events-none absolute left-[46%] top-[38%] flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
    <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/40"></span>
    <span class="h-3 w-3 rounded-full border-2 border-white/70 bg-[#E53935]"></span>
</span>
<span class="pointer-events-none absolute left-[44%] top-[34%] flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
    <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/30" style="animation-delay:.6s"></span>
    <span class="h-2.5 w-2.5 rounded-full border border-white/70 bg-[#E53935]"></span>
</span>
<span class="pointer-events-none absolute left-[42%] top-[42%] flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
    <span class="absolute h-full w-full animate-ping rounded-full bg-[#E53935]/30" style="animation-delay:1.1s"></span>
    <span class="h-2.5 w-2.5 rounded-full border border-white/70 bg-[#E53935]"></span>
</span>
<span class="pointer-events-none absolute left-[52%] top-[36%] flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
    <span class="h-2 w-2 rounded-full border border-white/70 bg-[#E53935]"></span>
</span>
<span class="pointer-events-none absolute left-[49%] top-[44%] flex h-5 w-5 -translate-x-1/2 -translate-y-1/2 items-center justify-center">
    <span class="h-2 w-2 rounded-full border border-white/70 bg-[#E53935]"></span>
</span>
HTML;

    public function listenLinks(): array
    {
        $saved = Setting::get('footer_listen_links');
        if (is_array($saved) && count($saved)) {
            return array_values(array_filter($saved, fn ($l) => ! empty($l['label']) && ! empty($l['url'])));
        }

        return self::DEFAULT_LISTEN_LINKS;
    }

    public function mapHtml(): string
    {
        $html = (string) Setting::get('footer_map_html', '');

        return trim($html) !== '' ? $html : self::DEFAULT_MAP_HTML;
    }

    public function socialItems(): array
    {
        $saved = Setting::get('footer_social_items');
        if (is_array($saved) && count($saved)) {
            return array_values(array_filter($saved, fn ($s) => ! empty($s['label']) && ! empty($s['url'])));
        }

        return self::DEFAULT_SOCIAL_ITEMS;
    }

    public function donate(): array
    {
        $saved = Setting::get('footer_donate', []);
        $d = is_array($saved) ? $saved : [];

        return [
            'url' => $d['url'] ?? self::DEFAULT_DONATE['url'],
            'label' => $d['label'] ?? self::DEFAULT_DONATE['label'],
            'from' => $d['from'] ?? self::DEFAULT_DONATE['from'],
            'to' => $d['to'] ?? self::DEFAULT_DONATE['to'],
        ];
    }

    public function tickerCustom(): ?string
    {
        $v = trim((string) Setting::get('ticker_custom', ''));

        return $v !== '' ? $v : null;
    }

    /** Mix a hex color toward white (t>0) or black (t<0). */
    private function mix(string $hex, string $toward, float $amount): string
    {
        $a = $this->rgb($hex);
        $b = $this->rgb($toward);
        $c = array_map(fn ($x, $y) => (int) round($x + ($y - $x) * $amount), $a, $b);

        return sprintf('#%02x%02x%02x', $c[0], $c[1], $c[2]);
    }

    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }
}
