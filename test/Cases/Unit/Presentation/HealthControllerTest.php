<?php

declare(strict_types=1);

namespace HyperfTest\Cases\Unit\Presentation;

use App\Application\UseCase\CheckHealth;
use App\Domain\Repository\DatabaseRepositoryInterface;
use App\Presentation\Http\Controller\HealthController;
use Hyperf\HttpMessage\Server\Response as ServerResponse;
use Hyperf\HttpServer\Response;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class HealthControllerTest extends TestCase
{
    #[TestWith([true, 200])]
    #[TestWith([false, 503])]
    public function testStatusReflectsDatabaseAvailability(bool $available, int $status): void
    {
        $repository = new class($available) implements DatabaseRepositoryInterface {
            public function __construct(private readonly bool $available)
            {
            }

            public function isAvailable(): bool
            {
                return $this->available;
            }
        };

        $response = (new HealthController(new CheckHealth($repository), new Response(new ServerResponse())))->show();

        self::assertSame($status, $response->getStatusCode());
        self::assertSame(['database' => $available], json_decode((string) $response->getBody(), true));
    }
}
