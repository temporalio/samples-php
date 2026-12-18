<?php

declare(strict_types=1);

namespace Temporal\Samples\NexusManualOperation\Handler;

use Temporal\Nexus\Attribute\ServiceHandler;
use Temporal\Samples\NexusManualOperation\Service\SampleNexusService;

#[ServiceHandler(SampleNexusService::class)]
final class SampleNexusServiceImpl
{
    public function __construct(
        private readonly ExternalJobClient $client = new ExternalJobClient(),
    ) {}

    public function startJob(): JobOperationHandler
    {
        return new JobOperationHandler($this->client);
    }
}
