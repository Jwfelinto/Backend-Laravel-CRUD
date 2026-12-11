<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create());
        Client::factory()->count(105)->create();
    }

    #[Test]
    public function listings_default_to_ten_items_per_page(): void
    {
        $this->getJson('/api/clientes')
            ->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 105);
    }

    #[Test]
    public function the_page_size_is_capped_at_one_hundred(): void
    {
        foreach (['0', '5000'] as $requested) {
            $this->getJson("/api/clientes?pagination={$requested}")
                ->assertStatus(200)
                ->assertJsonCount(100, 'data')
                ->assertJsonPath('meta.per_page', 100)
                ->assertJsonPath('meta.last_page', 2);
        }
    }

    #[Test]
    public function a_valid_page_size_is_respected(): void
    {
        $this->getJson('/api/clientes?pagination=25&page=5')
            ->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 25)
            ->assertJsonPath('meta.current_page', 5);
    }
}
