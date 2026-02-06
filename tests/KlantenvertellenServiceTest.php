<?php

namespace Wefabric\Klantenvertellen\Tests;

use Illuminate\Support\Facades\Log;
use Wefabric\Klantenvertellen\KlantenvertellenService;

class KlantenvertellenServiceTest extends TestCase
{
    protected function getSampleXmlContent(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed>
    <averageRating>9.2</averageRating>
    <numberReviews>150</numberReviews>
    <locationName>Wefabric</locationName>
    <viewReviewUrl>https://www.klantenvertellen.nl/reviews/wefabric</viewReviewUrl>
    <reviews>
        <reviews>
            <reviewId>12345</reviewId>
            <reviewAuthor>John Doe</reviewAuthor>
            <city>Leeuwarden</city>
            <rating>10</rating>
            <dateSince>2023-10-27 10:00:00</dateSince>
            <reviewContent>
                <questionGroup>DEFAULT_ONELINER</questionGroup>
                <rating>Excellent service!</rating>
            </reviewContent>
            <reviewContent>
                <questionGroup>DEFAULT_OPINION</questionGroup>
                <rating>They moved my stuff quickly and safely.</rating>
            </reviewContent>
        </reviews>
        <reviews>
            <reviewId>12346</reviewId>
            <reviewAuthor>Jane Smith</reviewAuthor>
            <city>Groningen</city>
            <rating>8</rating>
            <dateSince>2023-10-26 14:30:00</dateSince>
            <reviewContent>
                <questionGroup>DEFAULT_ONELINER</questionGroup>
                <rating>Good experience</rating>
            </reviewContent>
            <reviewContent>
                <questionGroup>DEFAULT_OPINION</questionGroup>
                <rating>Very friendly staff.</rating>
            </reviewContent>
        </reviews>
    </reviews>
</feed>
XML;
    }

    public function test_get_feed_data_returns_parsed_data()
    {
        $service = $this->getMockBuilder(KlantenvertellenService::class)
            ->onlyMethods(['rememberInCache'])
            ->getMock();

        $service->method('rememberInCache')
            ->willReturn($this->getSampleXmlContent());

        $data = $service->getFeedData();

        $this->assertNotNull($data);
        $this->assertEquals('9.2', $data['averageRating']);
        $this->assertEquals('150', $data['numberReviews']);
        $this->assertEquals('Wefabric', $data['locationName']);
        $this->assertCount(2, $data['reviews']);

        $this->assertEquals('John Doe', $data['reviews'][0]['author']);
        $this->assertEquals('Leeuwarden', $data['reviews'][0]['city']);
        $this->assertEquals('10', $data['reviews'][0]['rating']);
        $this->assertEquals('27-10-2023', $data['reviews'][0]['date']);
        $this->assertEquals('Excellent service!', $data['reviews'][0]['oneliner']);
        $this->assertEquals('They moved my stuff quickly and safely.', $data['reviews'][0]['opinion']);
    }

    public function test_get_feed_data_handles_empty_xml()
    {
        $service = $this->getMockBuilder(KlantenvertellenService::class)
            ->onlyMethods(['rememberInCache'])
            ->getMock();

        $service->method('rememberInCache')
            ->willReturn(null);

        $data = $service->getFeedData();

        $this->assertNull($data);
    }

    public function test_get_feed_data_handles_invalid_xml()
    {
        $service = $this->getMockBuilder(KlantenvertellenService::class)
            ->onlyMethods(['rememberInCache'])
            ->getMock();

        $service->method('rememberInCache')
            ->willReturn('invalid xml');

        $data = $service->getFeedData();

        $this->assertNull($data);
    }

    public function test_get_feed_data_limits_to_15_reviews()
    {
        $xmlHeader = '<?xml version="1.0" encoding="UTF-8"?><feed><reviews>';
        $xmlFooter = '</reviews></feed>';
        $reviewXml = '
        <reviews>
            <reviewAuthor>Tester</reviewAuthor>
            <reviewContent>
                <questionGroup>DEFAULT_ONELINER</questionGroup>
                <rating>Test</rating>
            </reviewContent>
        </reviews>';

        $fullXml = $xmlHeader . str_repeat($reviewXml, 20) . $xmlFooter;

        $service = $this->getMockBuilder(KlantenvertellenService::class)
            ->onlyMethods(['rememberInCache'])
            ->getMock();

        $service->method('rememberInCache')
            ->willReturn($fullXml);

        $data = $service->getFeedData();

        $this->assertCount(15, $data['reviews']);
    }

    public function test_service_is_registered_in_container()
    {
        $app = \Illuminate\Container\Container::getInstance();
        $provider = new \Wefabric\Klantenvertellen\KlantenvertellenServiceProvider($app);
        $provider->register();

        $this->assertTrue($app->bound(KlantenvertellenService::class));
        $this->assertInstanceOf(KlantenvertellenService::class, $app->make(KlantenvertellenService::class));
    }
}
