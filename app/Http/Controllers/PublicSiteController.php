<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $services = $this->services();
        $metadata = [
            'title' => 'Network, MikroTik & Wi-Fi Billing in Kenya | SwordTech',
            'description' => 'Plan business networks or launch a paid public Wi-Fi hotspot in Kenya. SwordTech offers MikroTik setup, M-Pesa billing and router management.',
            'canonical' => route('public.home'),
        ];

        return view('public.home', [
            'services' => $services,
            'metadata' => $metadata,
            'schemaJson' => $this->schemaJson(
                $metadata['canonical'],
                $metadata['title'],
                $metadata['description']
            ),
            'whatsappUrl' => $this->whatsappUrl('Hello SwordTech, I would like to discuss a network or Wi-Fi project in Kenya.'),
        ]);
    }

    public function hotspotBilling(): View
    {
        $metadata = [
            'title' => 'MikroTik Hotspot Billing & M-Pesa in Kenya | SwordTech',
            'description' => 'Run paid public Wi-Fi in Kenya with MikroTik provisioning and M-Pesa STK Push that settles to your account. 15-day trial; plans start at KES 250/month.',
            'canonical' => route('public.hotspot-billing'),
        ];

        return view('public.hotspot-billing', [
            'metadata' => $metadata,
            'schemaJson' => $this->schemaJson(
                $metadata['canonical'],
                $metadata['title'],
                $metadata['description'],
                'MikroTik hotspot billing and public Wi-Fi management',
                250
            ),
            'whatsappUrl' => $this->whatsappUrl('Hello SwordTech, I would like to discuss MikroTik hotspot billing and M-Pesa Wi-Fi setup.'),
        ]);
    }

    public function showService(string $slug): View
    {
        $services = $this->services();
        $service = $services[$slug] ?? abort(404);
        $canonical = route('public.services.show', ['slug' => $slug]);
        $metadata = [
            'title' => $service['title'],
            'description' => $service['description'],
            'canonical' => $canonical,
        ];

        return view('public.service', [
            'service' => $service,
            'relatedServices' => array_slice(array_diff_key($services, [$slug => true]), 0, 3, true),
            'slug' => $slug,
            'metadata' => $metadata,
            'schemaJson' => $this->schemaJson(
                $canonical,
                $metadata['title'],
                $metadata['description'],
                $service['name']
            ),
            'whatsappUrl' => $this->whatsappUrl('Hello SwordTech, I am interested in '.$service['name'].'.'),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = [
            route('public.home'),
            route('public.hotspot-billing'),
        ];

        foreach (array_keys($this->services()) as $slug) {
            $urls[] = route('public.services.show', ['slug' => $slug]);
        }

        return response()->view(
            'public.sitemap',
            ['urls' => $urls],
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8']
        );
    }

    public function robots(): Response
    {
        $contents = implode(PHP_EOL, [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /login',
            'Disallow: /payments/',
            'Disallow: /mikrotik/',
            'Sitemap: '.route('public.sitemap'),
            '',
        ]);

        return response($contents, 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    private function schemaJson(
        string $pageUrl,
        string $pageTitle,
        string $pageDescription,
        ?string $serviceName = null,
        ?int $priceFrom = null
    ): string {
        $businessId = route('public.home').'#business';
        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $businessId,
                'name' => 'SwordTech',
                'url' => route('public.home'),
                'telephone' => '+254180516997',
                'email' => 'e.mushene@gmail.com',
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Kenya',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => route('public.home').'#website',
                'url' => route('public.home'),
                'name' => 'SwordTech',
                'inLanguage' => 'en-KE',
            ],
            [
                '@type' => 'WebPage',
                '@id' => $pageUrl.'#webpage',
                'url' => $pageUrl,
                'name' => $pageTitle,
                'description' => $pageDescription,
                'inLanguage' => 'en-KE',
                'isPartOf' => [
                    '@id' => route('public.home').'#website',
                ],
                'about' => [
                    '@id' => $businessId,
                ],
            ],
        ];

        if ($serviceName !== null) {
            $service = [
                '@type' => 'Service',
                'name' => $serviceName,
                'description' => $pageDescription,
                'provider' => [
                    '@id' => $businessId,
                ],
                'areaServed' => [
                    '@type' => 'Country',
                    'name' => 'Kenya',
                ],
            ];

            if ($priceFrom !== null) {
                $service['offers'] = [
                    '@type' => 'Offer',
                    'price' => (string) $priceFrom,
                    'priceCurrency' => 'KES',
                    'description' => 'Monthly router management starts at KES '.$priceFrom.' for one router.',
                    'url' => $pageUrl,
                ];
            }

            $graph[] = $service;
        }

        return json_encode([
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    private function whatsappUrl(string $message): string
    {
        return 'https://wa.me/254180516997?text='.rawurlencode($message);
    }

    /**
     * @return array<string, array{
     *     name: string,
     *     summary: string,
     *     title: string,
     *     description: string,
     *     intro: string,
     *     overview: string,
     *     ideal_for: list<string>,
     *     deliverables: list<string>,
     *     process: list<string>,
     *     faqs: list<array{question: string, answer: string}>
     * }>
     */
    private function services(): array
    {
        return [
            'network-design-installation' => [
                'name' => 'Network Design & Provisioning',
                'summary' => 'Plan, install and configure reliable wired and wireless networks for your business or venue.',
                'title' => 'Network Design & Installation in Kenya | SwordTech',
                'description' => 'Get business network planning, installation and provisioning in Kenya, including Wi-Fi coverage, routing, cabling and handover.',
                'intro' => 'A business network designed around the way your people work.',
                'overview' => 'We help scope, configure and provision wired and wireless networks for offices, hospitality venues, apartments, schools and other public spaces. Start with a new deployment or get help improving an existing setup.',
                'ideal_for' => [
                    'Offices and growing small businesses',
                    'Hotels, restaurants, apartments and shared spaces',
                    'Organizations improving Wi-Fi coverage or network reliability',
                ],
                'deliverables' => [
                    'A practical network and coverage plan',
                    'Router, switch and access point configuration',
                    'Installation coordination, testing and handover notes',
                ],
                'process' => [
                    'Discuss your site, users, coverage goals and current equipment.',
                    'Agree on a suitable design, equipment scope and deployment plan.',
                    'Configure and test the network, then hand over the setup and next steps.',
                ],
                'faqs' => [
                    [
                        'question' => 'Can you improve an existing network?',
                        'answer' => 'Yes. We can review the current layout and equipment, identify bottlenecks and recommend a staged improvement plan.',
                    ],
                    [
                        'question' => 'Do you work outside Nairobi?',
                        'answer' => 'SwordTech is based in Nairobi. Share your project location and requirements so we can confirm the right support approach.',
                    ],
                ],
            ],
            'mikrotik-router-setup' => [
                'name' => 'MikroTik Router Setup',
                'summary' => 'Configure MikroTik RouterOS for business networks, hotspot access, user packages and network management.',
                'title' => 'MikroTik Router Setup & Configuration in Kenya | SwordTech',
                'description' => 'MikroTik router configuration in Kenya for business networks, hotspot portals, access packages, bandwidth controls and provisioning.',
                'intro' => 'MikroTik configuration that fits your network and operating needs.',
                'overview' => 'Get help with MikroTik RouterOS configuration for new deployments and existing networks. We can scope routing, network access, hotspot packages and provisioning workflows around your site and customer experience.',
                'ideal_for' => [
                    'Businesses using MikroTik routers',
                    'Venue operators launching or improving hotspot access',
                    'Teams that need help troubleshooting RouterOS configuration',
                ],
                'deliverables' => [
                    'Router and network configuration based on agreed requirements',
                    'Hotspot profiles, access packages or user provisioning where applicable',
                    'Testing, configuration handover and operating guidance',
                ],
                'process' => [
                    'Review your router model, network layout and desired features.',
                    'Confirm the configuration scope and any dependencies.',
                    'Apply and test the configuration, then document the handover.',
                ],
                'faqs' => [
                    [
                        'question' => 'Can you configure a MikroTik hotspot?',
                        'answer' => 'Yes. We can scope captive portal, user access, package profiles and provisioning requirements for your venue.',
                    ],
                    [
                        'question' => 'Can you work with an existing MikroTik setup?',
                        'answer' => 'Yes. We can review an existing setup and agree on troubleshooting, cleanup or a planned migration before changes are made.',
                    ],
                ],
            ],
            'public-wifi-hotspot' => [
                'name' => 'Public Wi-Fi & Hotspot Setup',
                'summary' => 'Launch managed guest Wi-Fi or paid hotspot access for public venues, with a clear plan for coverage and operations.',
                'title' => 'Public Wi-Fi & Hotspot Business Setup | SwordTech Kenya',
                'description' => 'Plan public Wi-Fi and hotspot systems in Kenya for venues and entrepreneurs, including coverage, MikroTik access and provisioning.',
                'intro' => 'Make guest Wi-Fi easier to use—and easier to manage.',
                'overview' => 'We help public venues and aspiring hotspot operators plan Wi-Fi access around coverage, capacity, customer flow and day-to-day operations. Depending on the project, this may include MikroTik hotspot configuration, access packages and payment-connected provisioning.',
                'ideal_for' => [
                    'Hotels, cafes, restaurants and event venues',
                    'Apartment, campus and shared-space operators',
                    'Entrepreneurs exploring a public Wi-Fi business',
                ],
                'deliverables' => [
                    'Venue and hotspot requirements review',
                    'Wi-Fi access and hotspot configuration plan',
                    'User package and provisioning workflow recommendations',
                ],
                'process' => [
                    'Map your venue, expected users and access model.',
                    'Plan coverage, equipment, internet dependencies and customer flow.',
                    'Configure and test the agreed hotspot experience and operating process.',
                ],
                'faqs' => [
                    [
                        'question' => 'Can public Wi-Fi access be paid?',
                        'answer' => 'Paid access can be part of a suitable hotspot design. Payment provider, connectivity and operational requirements are scoped for each project.',
                    ],
                    [
                        'question' => 'Can you help me start a Wi-Fi business?',
                        'answer' => 'Yes. We can help assess the technical setup, venue, customer access model and operating needs. Business, licensing and regulatory obligations should be independently confirmed before launch.',
                    ],
                ],
            ],
            'fibre-networking' => [
                'name' => 'Fibre & Structured Cabling',
                'summary' => 'Plan fibre and structured cabling requirements for business connectivity, buildings and network expansions.',
                'title' => 'Fibre Network Planning & Installation in Kenya | SwordTech',
                'description' => 'Plan fibre and structured cabling for business networks in Kenya, from site requirements and route planning to testing and handover.',
                'intro' => 'Build the wired foundation your network depends on.',
                'overview' => 'We help businesses plan fibre and structured cabling projects that connect rooms, floors and sites. The exact installation scope depends on the building, route, access and provider requirements.',
                'ideal_for' => [
                    'New offices, hospitality venues and commercial spaces',
                    'Buildings expanding or reorganizing their network',
                    'Teams connecting equipment rooms, floors or nearby facilities',
                ],
                'deliverables' => [
                    'Site and connectivity requirements review',
                    'Cable route and network handoff planning',
                    'Installation coordination, testing requirements and handover',
                ],
                'process' => [
                    'Review the site, route, endpoints and existing infrastructure.',
                    'Confirm the technical scope, dependencies and installation plan.',
                    'Coordinate the agreed work and verify the completed connection.',
                ],
                'faqs' => [
                    [
                        'question' => 'Can you assess a site before installation?',
                        'answer' => 'Yes. A site review helps identify routes, endpoints, building constraints and any provider coordination needed.',
                    ],
                    [
                        'question' => 'Do you provide internet service?',
                        'answer' => 'This page covers network and fibre project support. Internet availability and last-mile service depend on providers serving your location.',
                    ],
                ],
            ],
            'internet-business-setup' => [
                'name' => 'Start an Internet Business',
                'summary' => 'Turn an internet or hotspot business idea into a scoped network, access and operations plan.',
                'title' => 'Start an Internet or Wi-Fi Business in Kenya | SwordTech',
                'description' => 'Explore the technical setup for an internet or public Wi-Fi business in Kenya: network planning, MikroTik, access packages and operations.',
                'intro' => 'Plan the technology behind your internet business before you invest.',
                'overview' => 'Starting a connectivity business involves more than buying a router. We help you think through the site, customer demand, internet dependencies, access model, network equipment and operational workflow before deployment.',
                'ideal_for' => [
                    'Entrepreneurs considering paid public Wi-Fi',
                    'Venue owners evaluating guest access as a service',
                    'Existing operators planning a new site or upgrade',
                ],
                'deliverables' => [
                    'Initial technical and site requirements discussion',
                    'Network, hotspot and access-package recommendations',
                    'A staged implementation scope to support planning and budgeting',
                ],
                'process' => [
                    'Share your business model, location, budget range and target customers.',
                    'Assess technical dependencies, coverage and operating considerations.',
                    'Agree on a realistic implementation plan and next steps.',
                ],
                'faqs' => [
                    [
                        'question' => 'Can you guarantee a specific business return?',
                        'answer' => 'No. Results depend on demand, costs, connectivity, pricing and operations. We focus on technical planning and do not guarantee revenue.',
                    ],
                    [
                        'question' => 'Will I need approvals or a licence?',
                        'answer' => 'Requirements depend on your business model and current rules. Confirm applicable licensing, spectrum, consumer and data obligations with the relevant Kenyan authorities and qualified advisors.',
                    ],
                ],
            ],
            'computer-it-support' => [
                'name' => 'Computer & IT Services',
                'summary' => 'Get practical computer setup, small-office IT and connectivity troubleshooting for your team.',
                'title' => 'Computer & IT Services in Nairobi | SwordTech',
                'description' => 'Computer and small-business IT support in Nairobi, including workstation setup, connectivity troubleshooting and office network support.',
                'intro' => 'Practical IT help for the computers and connections your business relies on.',
                'overview' => 'We support small organizations with computer setup and everyday IT issues connected to their working environment. Tell us what is failing, what equipment you use and where the work is needed so we can confirm the right scope.',
                'ideal_for' => [
                    'Small businesses setting up or refreshing workstations',
                    'Teams experiencing recurring network or device issues',
                    'Offices that need coordinated computer and network support',
                ],
                'deliverables' => [
                    'Workstation and connectivity requirements review',
                    'Setup or troubleshooting for the agreed devices and services',
                    'Practical recommendations for maintenance and next steps',
                ],
                'process' => [
                    'Describe the issue, affected equipment and urgency.',
                    'Confirm whether remote or on-site assessment is appropriate.',
                    'Complete the agreed support work and share the outcome.',
                ],
                'faqs' => [
                    [
                        'question' => 'Do you provide on-site support?',
                        'answer' => 'On-site availability depends on the location and the nature of the work. Contact us with your requirements to confirm.',
                    ],
                    [
                        'question' => 'Can computer support include network issues?',
                        'answer' => 'Yes. We can assess workstation and local network symptoms together where they are part of the same business issue.',
                    ],
                ],
            ],
        ];
    }
}
