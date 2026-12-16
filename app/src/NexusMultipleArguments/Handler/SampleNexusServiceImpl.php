<?php

declare(strict_types=1);

namespace Temporal\Samples\NexusMultipleArguments\Handler;

use Temporal\Client\WorkflowOptions;
use Temporal\Nexus\Attribute\ServiceHandler;
use Temporal\Nexus\Handler\OperationStartResult;
use Temporal\Nexus\Nexus;
use Temporal\Nexus\NexusClient;
use Temporal\Samples\Nexus\Handler\EchoClient;
use Temporal\Samples\Nexus\Handler\EchoClientImpl;
use Temporal\Samples\Nexus\Service\EchoInput;
use Temporal\Samples\Nexus\Service\EchoOutput;
use Temporal\Samples\Nexus\Service\HelloInput;
use Temporal\Samples\Nexus\Service\HelloOutput;
use Temporal\Samples\Nexus\Service\SampleNexusService;

#[ServiceHandler(SampleNexusService::class)]
final class SampleNexusServiceImpl
{
    private EchoClient $echoClient;

    public function __construct(?EchoClient $echoClient = null)
    {
        $this->echoClient = $echoClient ?? new EchoClientImpl();
    }

    public function echo(EchoInput $input): EchoOutput
    {
        return $this->echoClient->echo($input);
    }

    /**
     * @return OperationStartResult<HelloOutput>
     */
    public function hello(NexusClient $client, HelloInput $input): OperationStartResult
    {
        return $client->startWorkflow(
            HelloHandlerWorkflow::class,
            WorkflowOptions::new()->withWorkflowId(Nexus::getStartDetails()->requestId),
            $input->name,
            $input->language,
        );
    }
}
