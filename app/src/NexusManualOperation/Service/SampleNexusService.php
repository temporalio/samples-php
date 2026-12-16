<?php

declare(strict_types=1);

namespace Temporal\Samples\NexusManualOperation\Service;

use Temporal\Nexus\Attribute\Operation;
use Temporal\Nexus\Attribute\Service;

#[Service]
interface SampleNexusService
{
    #[Operation]
    public function startJob(JobInput $input): JobResult;
}
