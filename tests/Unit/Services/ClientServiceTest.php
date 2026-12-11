<?php

namespace Tests\Unit\Services;

use App\Exceptions\ClientHasProjectsException;
use App\Models\Client;
use App\Repositories\Interfaces\ClientRepositoryInterface;
use App\Services\ClientService;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClientServiceTest extends TestCase
{
    #[Test]
    public function delete_client_refuses_a_client_that_has_projects(): void
    {
        $client = $this->clientWithProjects(true);
        $client->shouldNotReceive('delete');

        $this->expectException(ClientHasProjectsException::class);

        $this->service()->deleteClient($client);
    }

    #[Test]
    public function delete_client_deletes_a_client_without_projects(): void
    {
        $client = $this->clientWithProjects(false);
        $client->shouldReceive('delete')->once()->andReturnTrue();

        $this->service()->deleteClient($client);
    }

    #[Test]
    public function client_has_projects_exception_renders_a_409_conflict(): void
    {
        $response = (new ClientHasProjectsException)->render();

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame(
            ['message' => 'Client cannot be deleted because it has projects.'],
            $response->getData(true),
        );
    }

    private function clientWithProjects(bool $hasProjects): Client&MockInterface
    {
        $client = Mockery::mock(Client::class)->makePartial();
        $client->shouldReceive('projects->exists')->once()->andReturn($hasProjects);

        return $client;
    }

    private function service(): ClientService
    {
        return new ClientService(Mockery::mock(ClientRepositoryInterface::class));
    }
}
