<?php

declare(strict_types=1);

namespace Temporal\Samples\NexusCancellation\Caller;

use Carbon\CarbonInterval;
use Temporal\Exception\Failure\CanceledFailure;
use Temporal\Exception\Failure\NexusOperationFailure;
use Temporal\Samples\Nexus\Service\HelloInput;
use Temporal\Samples\Nexus\Service\HelloOutput;
use Temporal\Samples\Nexus\Service\Language;
use Temporal\Workflow;
use Temporal\Workflow\NexusOperationCancellationType;
use Temporal\Workflow\NexusOperationOptions;
use Temporal\Workflow\NexusServiceStubInterface;

class HelloCallerWorkflowImpl implements HelloCallerWorkflow
{
    private NexusServiceStubInterface $sampleNexusService;

    public function __construct()
    {
        $this->sampleNexusService = Workflow::newUntypedNexusServiceStub(
            NexusOperationOptions::new()
                ->withEndpoint(CallerWorker::ENDPOINT_NAME)
                ->withService('SampleNexusService')
                ->withScheduleToCloseTimeout(CarbonInterval::seconds(10))
                ->withCancellationType(NexusOperationCancellationType::WaitRequested),
        );
    }

    public function hello(string $message): string
    {
        $promises = [];

        $scope = Workflow::async(function () use ($message, &$promises): void {
            foreach (Language::cases() as $language) {
                $promises[] = $this->sampleNexusService->executeAsync(
                    'hello',
                    [new HelloInput($message, $language)],
                    HelloOutput::class,
                );
            }
        });

        /** @var HelloOutput $first */
        $first = Workflow::any($promises);

        $scope->cancel();

        foreach ($promises as $promise) {
            try {
                Workflow::await($promise);
            } catch (CanceledFailure) {
            } catch (NexusOperationFailure $e) {
                if (!$e->getPrevious() instanceof CanceledFailure) {
                    throw $e;
                }
            }
        }

        return $first->message;
    }
}
