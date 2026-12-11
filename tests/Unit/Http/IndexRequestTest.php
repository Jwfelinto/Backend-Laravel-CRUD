<?php

namespace Tests\Unit\Http;

use App\Http\Requests\IndexRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class IndexRequestTest extends TestCase
{
    public static function requestedSizes(): array
    {
        return [
            'missing' => [[], 10],
            'default value' => [['pagination' => '10'], 10],
            'small page' => [['pagination' => '25'], 25],
            'exactly the maximum' => [['pagination' => '100'], 100],
            'above the maximum' => [['pagination' => '5000'], 100],
            'zero, formerly "all"' => [['pagination' => '0'], 100],
            'negative' => [['pagination' => '-3'], 1],
            'non-numeric' => [['pagination' => 'all'], 10],
            'empty string' => [['pagination' => ''], 10],
            'array input' => [['pagination' => ['50']], 10],
        ];
    }

    #[Test]
    #[DataProvider('requestedSizes')]
    public function it_keeps_the_page_size_within_bounds(array $query, int $expected): void
    {
        $request = IndexRequest::create('/', 'GET', $query);

        $this->assertSame($expected, $request->perPage());
    }
}
