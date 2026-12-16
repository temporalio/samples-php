<?php

declare(strict_types=1);

namespace Temporal\Samples\Nexus\Service;

use Temporal\Nexus\Attribute\AsyncOperation;
use Temporal\Nexus\Attribute\Operation;
use Temporal\Nexus\Attribute\Service;
use Temporal\Nexus\WorkflowHandle;

#[Service]
interface SampleNexusService
{
    #[AsyncOperation(resultType: HelloOutput::class)]
    public function hello(HelloInput $input): WorkflowHandle;

    #[Operation]
    public function echo(EchoInput $input): EchoOutput;
}
