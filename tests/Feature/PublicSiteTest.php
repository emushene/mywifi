<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_homepage_includes_search_metadata_services_and_business_schema(): void
    {
        $response = $this->get(route('public.home'));

        $response->assertOk()
            ->assertSee('name="description"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee(route('public.hotspot-billing'), false)
            ->assertSee(route('public.services.show', ['slug' => 'public-wifi-hotspot']), false)
            ->assertSee('"@type":"Organization"', false);

        $matched = preg_match(
            '/<script type="application\/ld\+json">(.*?)<\/script>/s',
            $response->getContent(),
            $schemaMatch
        );

        $this->assertSame(1, $matched);
        $schema = json_decode($schemaMatch[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('https://schema.org', $schema['@context']);
    }

    public function test_hotspot_billing_page_has_search_content_pricing_and_service_offer_schema(): void
    {
        $response = $this->get(route('public.hotspot-billing'));

        $response->assertOk()
            ->assertSee('MikroTik Hotspot Billing &amp; M-Pesa in Kenya | SwordTech', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('5+ routers')
            ->assertSee('KES 250')
            ->assertSee('KES 400')
            ->assertSee('KES 600')
            ->assertSee('KES 700')
            ->assertSee('KES 1,000')
            ->assertSee('Hotspot sales commission is 0%')
            ->assertSee('15-day free trial')
            ->assertSee('settle directly to your M-Pesa account')
            ->assertSee('M-Pesa STK Push');

        $matched = preg_match(
            '/<script type="application\/ld\+json">(.*?)<\/script>/s',
            $response->getContent(),
            $schemaMatch
        );

        $this->assertSame(1, $matched);
        $schema = json_decode($schemaMatch[1], true, 512, JSON_THROW_ON_ERROR);
        $service = array_values(array_filter(
            $schema['@graph'],
            fn (array $entry): bool => $entry['@type'] === 'Service'
        ))[0];

        $this->assertSame('250', $service['offers']['price']);
        $this->assertSame('KES', $service['offers']['priceCurrency']);
    }

    public function test_service_pages_have_unique_content_and_service_schema(): void
    {
        $response = $this->get(route('public.services.show', ['slug' => 'mikrotik-router-setup']));

        $response->assertOk()
            ->assertSee('MikroTik configuration that fits your network and operating needs.')
            ->assertSee('"@type":"Service"', false)
            ->assertSee(route('public.services.show', ['slug' => 'mikrotik-router-setup']), false);
    }

    public function test_unknown_service_page_returns_not_found(): void
    {
        $this->get('/services/not-a-service')->assertNotFound();
    }

    public function test_sitemap_and_robots_expose_search_crawl_configuration(): void
    {
        $this->get(route('public.sitemap'))
            ->assertOk()
            ->assertSee('<urlset', false)
            ->assertSee(route('public.home'), false)
            ->assertSee(route('public.hotspot-billing'), false)
            ->assertSee(route('public.services.show', ['slug' => 'fibre-networking']), false);

        $this->get(route('public.robots'))
            ->assertOk()
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Sitemap: '.route('public.sitemap'), false);
    }
}
