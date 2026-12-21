<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PortfolioDesign extends Model
{
    protected $fillable = ['page_template_id', 'customer_page_id', 'settings'];

    protected $casts = ['settings' => 'array'];

    public const HEADINGS = [
        'cover' => 'Personal', 'title' => 'Portfolio', 'contents' => 'Table of Contents',
        'about' => 'Who I Am', 'services' => 'What I Do', 'skills' => 'Skills Snapshot',
        'process' => 'My Process', 'projects' => 'Project', 'future' => 'Where I’m Going',
        'contact' => 'Let’s connect', 'closing' => 'The', 'end' => 'End',
    ];

    public const SECTIONS = ['contents', 'about', 'services', 'skills', 'process', 'projects', 'future', 'contact', 'closing'];

    public const PHOTOS = ['about', 'future', 'contact'];

    public const COLORS = ['paper' => '#edecea', 'ink' => '#141312', 'accent' => '#bc722c'];

    public const FIELDS = [
        'name' => 'Display name', 'role' => 'Professional headline', 'intro' => 'Introduction',
        'bio' => 'About', 'overview' => 'Services introduction', 'services' => 'Services',
        'skills' => 'Skills', 'process' => 'Process steps', 'future' => 'Goals',
        'email' => 'Public email', 'website' => 'Website', 'social' => 'Social handle',
        'social_url' => 'Social link', 'location' => 'Location',
    ];

    public static function settingsFor(PageTemplate $template, ?int $pageId): array
    {
        return self::where('page_template_id', $template->id)->where('customer_page_id', $pageId)->first()?->settings ?? [];
    }

    public static function resolve(PageTemplate $template, ?CustomerPage $page, ?array $draft = null): array
    {
        $base = self::settingsFor($template, null);
        $custom = $draft ?? ($page ? self::settingsFor($template, $page->id) : $base);
        if (! $page) {
            $base = $custom;
        }
        $headings = array_map(fn ($label) => __($label), self::HEADINGS);
        if ($page?->cafe()) {
            $headings['cover'] = __('Café');
            $headings['title'] = __('Menu');
            $headings['projects'] = __('Menu');
        }
        $colors = self::COLORS;
        $colors['accent'] = match ($template->palette) {
            'iris' => '#5843db', 'pine' => '#246657', 'sea' => '#186b92', 'ember' => '#b84224', default => '#bc722c',
        };

        return [
            'headings' => array_replace($headings, $base['headings'] ?? [], $custom['headings'] ?? []),
            'colors' => array_replace($colors, $base['colors'] ?? [], $custom['colors'] ?? []),
            'positions' => array_replace(array_combine(self::SECTIONS, range(1, count(self::SECTIONS))), $base['positions'] ?? [], $custom['positions'] ?? []),
            'font' => $custom['font'] ?? $base['font'] ?? 'classic',
            'hidden' => $custom['hidden'] ?? $base['hidden'] ?? [],
            'content' => array_replace($page ? [
                'name' => $page->display_name, 'role' => $page->headline, 'bio' => $page->bio,
                'website' => $page->website, 'location' => $page->location,
            ] : self::sample(), $custom['content'] ?? []),
            'profile_qr' => $custom['profile_qr'] ?? false,
            'fit' => $custom['fit'] ?? [],
            'excluded' => $custom['excluded'] ?? [],
            'photos' => $custom['photos'] ?? [],
            'cases' => $custom['cases'] ?? [],
        ];
    }

    public static function sample(): array
    {
        return [
            'name' => 'Olivia Wilson', 'role' => 'Digital Marketing Specialist | Strategy, Content, Growth',
            'intro' => 'I’m a data-driven digital marketer with 5 years of experience crafting campaigns that connect brands with the right audience.',
            'bio' => 'I specialize in brand storytelling, content strategy, and digital growth. My approach combines creativity with performance — always backed by insights.',
            'overview' => 'I’ve built digital strategies across a range of industries including fashion, beauty, lifestyle, wellness, and creative tech. Each experience has sharpened my ability to adapt messaging to diverse audiences while maintaining strategic consistency.',
            'services' => "Digital Marketing Strategy\nContent & Campaign Planning\nSocial Media Planning\nEmail Marketing\nPaid Ad Strategy\nDigital Marketing Analytics",
            'skills' => "Strategy | Campaign planning, brand voice development\nGrowth | Organic traffic optimization, paid performance tracking\nContent | Email flows, blogs, landing page copy\nAnalytics | Engagement reports, A/B testing\nTools Used | Email platforms, CMS, ad managers, visual content tools",
            'process' => "Discovery | Brand goals, audience, voice\nResearch | Competitor and keyword insights\nPlanning | Editorial calendar and campaign schedule\nExecution | Content production and launch\nOptimization | Report, review, refine",
            'future' => "Expanding into conversion-focused content\nExploring deeper SEO and storytelling integration\nWorking more with conscious, mission-driven brands\nLong-term goal: Build my own small content studio",
            'email' => 'hello@reallygreatsite.com', 'website' => 'https://reallygreatsite.com', 'social' => '@reallygreatsite',
        ];
    }

    public static function sampleProjects(): array
    {
        return [
            ['title' => 'Lifestyle Brand Launch', 'company' => 'Liceria & Co.', 'goal' => 'Introduce a newly launched brand to an eco-conscious audience.', 'role' => 'I led the digital strategy from the ground up, developing the brand’s tone of voice and managing the launch across email, social media and web.', 'outcome' => 'The brand entered the market with a cohesive digital identity. The launch campaign drove strong engagement across social media and the welcome email series.'],
            ['title' => 'Wellness Email Funnel', 'company' => 'Ingoude Company', 'goal' => 'Create a retention funnel for a natural skincare line.', 'role' => 'Email copywriting, flow design, campaign analysis.', 'outcome' => "Segmented flows based on product categories\nIncrease in average open rate\nIncrease in returning customer rate"],
        ];
    }
}
