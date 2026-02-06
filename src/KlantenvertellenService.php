<?php

namespace Wefabric\Klantenvertellen;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class KlantenvertellenService
{

    const XML_URL = 'https://www.klantenvertellen.nl/v1/review/feed.xml';

    protected string $url;

    public function __construct()
    {

        $this->setXmlUrl();
    }

    private function setXmlUrl(): void
    {
        $this->url = self::XML_URL.'?hash='.config('klantenvertellen.hash');
    }

    /**
     * Get the feed data including reviews.
     *
     * @return array|null
     */
    public function getFeedData(): ?array
    {
        try {
            $xmlContent = $this->getXmlContent();

            if (!$xmlContent) {
                Log::error('KlantenvertellenService: No XML content found.');
                return null;
            }

            // Handle potential XML errors
            libxml_use_internal_errors(true);
            $xml = simplexml_load_string($xmlContent);
            if (!$xml) {
                $errors = libxml_get_errors();
                Log::error('KlantenvertellenService: XML parse error.', ['errors' => $errors]);
                libxml_clear_errors();
                return null;
            }

            $reviews = [];
            // Robust check for reviews using xpath
            $reviewElements = $xml->xpath('//reviews/reviews');
            
            if ($reviewElements) {
                foreach ($reviewElements as $review) {
                    $reviews[] = $this->parseReview($review);
                }
            } else {
                // Fallback: try if reviews are direct children of the first reviews tag
                if (isset($xml->reviews)) {
                    foreach ($xml->reviews as $review) {
                        // Check if it's actually a review and not just text
                        if (isset($review->reviewId)) {
                            $reviews[] = $this->parseReview($review);
                        }
                    }
                }
            }

            // Limit to last 15 reviews
            $reviews = array_slice($reviews, 0, 15);

            $data = [
                'averageRating' => (string) ($xml->averageRating ?? '0'),
                'numberReviews' => (string) ($xml->numberReviews ?? '0'),
                'locationName' => (string) ($xml->locationName ?? 'Onbekende locatie'),
                'viewReviewUrl' => (string) ($xml->viewReviewUrl ?? '#'),
                'reviews' => $reviews,
            ];

            Log::info('KlantenvertellenService: Feed data successfully retrieved.', [
                'reviews_count' => count($reviews),
                'location' => $data['locationName']
            ]);

            return $data;

        } catch (\Exception $e) {
            Log::error('KlantenvertellenService: Exception during getFeedData: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch XML content from URL.
     *
     * @return string|null
     */
    protected function getXmlContent(): ?string
    {
        return $this->rememberInCache(function () {
            if ($this->url) {
                $content = @file_get_contents($this->url);
                if ($content) {
                    Log::info('KlantenvertellenService: XML fetched from URL.');
                    return $content;
                }
                Log::warning('KlantenvertellenService: Failed to fetch XML from URL: ' . $this->url);
            }

            return null;
        });
    }

    /**
     * @param \Closure $callback
     * @return string|null
     */
    protected function rememberInCache(\Closure $callback): ?string
    {
        return Cache::remember('klantenvertellen_xml_content', now()->addMinutes((int)config('klantenvertellen.cache_duration', 1440)), $callback);
    }

    /**
     * Parse a single review element.
     *
     * @param \SimpleXMLElement $review
     * @return array
     */
    protected function parseReview(\SimpleXMLElement $review): array
    {
        $oneliner = '';
        $opinion = '';

        // Use xpath to find the specific content items, it's more robust
        if (isset($review->reviewContent)) {
            $contents = $review->xpath('.//reviewContent');
            foreach ($contents as $content) {
                $group = (string)$content->questionGroup;
                if ($group === 'DEFAULT_ONELINER') {
                    $oneliner = (string)$content->rating;
                } elseif ($group === 'DEFAULT_OPINION') {
                    $opinion = (string)$content->rating;
                }
            }
        }

        $date = (string) $review->dateSince;
        if ($date) {
            $timestamp = strtotime($date);
            if ($timestamp) {
                $date = date('d-m-Y', $timestamp);
            }
        }

        return [
            'author' => (string) $review->reviewAuthor,
            'city' => (string) $review->city,
            'rating' => (string) $review->rating,
            'date' => $date,
            'oneliner' => trim($oneliner),
            'opinion' => trim($opinion),
        ];
    }
}
