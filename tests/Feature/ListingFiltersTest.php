<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListingFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->admin()->create());
    }

    public static function invalidFilters(): array
    {
        return [
            'client name as an array' => ['/api/clientes?name[]=x', 'name'],
            'client cpf_cnpj as an array' => ['/api/clientes?cpf_cnpj[]=1', 'cpf_cnpj'],
            'user email as an array' => ['/api/usuarios?email[]=x', 'email'],
            'project client not an id' => ['/api/projetos?client=abc', 'client'],
            'project location as an array' => ['/api/projetos?location[]=1', 'location'],
            'project tools not a list of ids' => ['/api/projetos?tools=1,abc', 'tools'],
            'project date not a date' => ['/api/projetos?date=not-a-date', 'date'],
            'project date in another format' => ['/api/projetos?date=10/09/2024', 'date'],
            'project end before start' => ['/api/projetos?start_date=2024-09-10&end_date=2024-09-01', 'end_date'],
        ];
    }

    #[Test]
    #[DataProvider('invalidFilters')]
    public function invalid_filters_are_rejected_with_422(string $url, string $field): void
    {
        $this->getJson($url)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$field]);
    }

    #[Test]
    public function valid_and_empty_filters_are_accepted(): void
    {
        Client::factory()->create(['name' => 'Solar Corp']);
        Client::factory()->create(['name' => 'Wind Inc']);

        $this->getJson('/api/clientes?name=Solar&email=')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/projetos?tools=1,2&start_date=2024-09-01&end_date=2024-09-01')
            ->assertStatus(200);

        $this->getJson('/api/projetos?end_date=2024-09-01')
            ->assertStatus(200);
    }

    #[Test]
    public function unknown_query_parameters_are_ignored(): void
    {
        $this->getJson('/api/equipamentos?name[]=x&foo=bar')->assertStatus(200);
    }
}
