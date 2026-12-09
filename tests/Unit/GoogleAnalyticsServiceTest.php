<?php

namespace Tests\Unit;

use App\Services\GoogleAnalyticsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAnalyticsServiceTest extends TestCase
{
    public function test_fetch_account_properties_paginates_through_all_pages_with_max_page_size(): void
    {
        Http::fake([
            'https://analyticsadmin.googleapis.com/v1beta/accountSummaries*' => Http::sequence()
                ->push([
                    'accountSummaries' => [
                        [
                            'propertySummaries' => [
                                ['property' => 'properties/101', 'displayName' => 'Site One'],
                                ['property' => 'properties/102', 'displayName' => 'Site Two'],
                            ],
                        ],
                    ],
                    'nextPageToken' => 'page-2-token',
                ], 200)
                ->push([
                    'accountSummaries' => [
                        [
                            'propertySummaries' => [
                                ['property' => 'properties/102', 'displayName' => 'Site Two'], // duplicate guard
                                ['property' => 'properties/203', 'displayName' => 'Site Three'],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $properties = (new GoogleAnalyticsService())->fetchAccountProperties('fake-token');

        $this->assertCount(3, $properties);
        $this->assertSame([
            ['id' => '101', 'name' => 'Site One'],
            ['id' => '102', 'name' => 'Site Two'],
            ['id' => '203', 'name' => 'Site Three'],
        ], $properties);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $req) =>
            str_contains($req->url(), 'pageSize=200')
            && !str_contains($req->url(), 'pageToken=')
        );
        Http::assertSent(fn (Request $req) =>
            str_contains($req->url(), 'pageSize=200')
            && str_contains($req->url(), 'pageToken=page-2-token')
        );
    }

    public function test_searchable_ga4_selector_component_renders_properties_and_search_box(): void
    {
        $view = $this->blade(
            '<x-crm.ga4-property-selector :properties="$props" />',
            ['props' => [['id' => '445566', 'name' => 'Aspire Demo Property']]]
        );

        $view->assertSee('Search property name or ID...', false)
            ->assertSee('Aspire Demo Property', false)
            ->assertSee('445566', false)
            ->assertSee('saveGA4Property', false);
    }
}
