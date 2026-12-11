<?php

namespace Tests\Unit\Repositories;

use App\Repositories\Concerns\ResolvesPerPage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ResolvesPerPageTest extends TestCase
{
    public static function requestedSizes(): array
    {
        return [
            'missing' => [null, 10],
            'default value' => ['10', 10],
            'small page' => ['25', 25],
            'integer input' => [50, 50],
            'exactly the maximum' => ['100', 100],
            'above the maximum' => ['5000', 100],
            'zero, formerly "all"' => ['0', 100],
            'negative' => ['-3', 1],
            'non-numeric' => ['all', 10],
            'empty string' => ['', 10],
            'array input' => [['50'], 10],
        ];
    }

    #[Test]
    #[DataProvider('requestedSizes')]
    public function it_keeps_the_page_size_within_bounds(mixed $requested, int $expected): void
    {
        $resolver = new class
        {
            use ResolvesPerPage {
                perPage as public;
            }
        };

        $this->assertSame($expected, $resolver->perPage($requested));
    }
}
