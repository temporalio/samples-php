<?php

declare(strict_types=1);

namespace Temporal\Samples\NexusManualOperation\Caller;

use Carbon\CarbonInterval;
use Temporal\Exception\Failure\CanceledFailure;
use Temporal\Exception\Failure\NexusOperationFailure;
use Temporal\Samples\NexusManualOperation\Service\JobInput;
use Temporal\Samples\NexusManualOperation\Service\JobResult;
use Temporal\Workflow;
use Temporal\Workflow\NexusOperationCancellationType;
use Temporal\Workflow\NexusOperationHandle;
use Temporal\Workflow\NexusOperationOptions;
use Temporal\Workflow\NexusServiceStubInterface;

class JobCallerWorkflowImpl implements JobCallerWorkflow
{
    private NexusServiceStubInterface $stub;

    public function __construct()
    {
        $this->stub = Workflow::newUntypedNexusServiceStub(
            NexusOperationOptions::new()
                ->withEndpoint(CallerWorker::ENDPOINT_NAME)
                ->withService('SampleNexusService')
                ->withScheduleToCloseTimeout(CarbonInterval::seconds(20))
                ->withCancellationType(NexusOperationCancellationType::TryCancel),
        );
    }

    public function run(string $jobName): string
    {
        /** @var NexusOperationHandle<JobResult> $handle */
        $handle = $this->stub->start(
            'startJob',
            [new JobInput($jobName, instant: true)],
            JobResult::class,
        );

        if ($handle->getOperationToken() !== null) {
            throw new \LogicException('Sync result must not carry an operation token.');
        }

        /** @var JobResult $instantResult */
        $instantResult = $handle->getResult();

        $handle2 = null;
        $failure = null;
        $scope = Workflow::async(function () use ($jobName, &$handle2, &$failure): void {
            try {
                $handle2 = $this->stub->start(
                    'startJob',
                    [new JobInput($jobName)],
                    JobResult::class,
                );
            } catch (\Throwable $e) {
                $failure = $e;
                throw $e;
            }

            $handle2->getResult();
        });

        Workflow::await(function () use (&$handle2, &$failure): bool {
            return $handle2 !== null || $failure !== null;
        });

        if ($failure !== null) {
            throw $failure;
        }

        $token2 = $handle2->getOperationToken();

        Workflow::timer(1);
        $scope->cancel();

        $cancelled = false;

        try {
            $scope->await();
        } catch (CanceledFailure) {
            $cancelled = true;
        } catch (NexusOperationFailure $e) {
            if (!$e->getPrevious() instanceof CanceledFailure) {
                throw $e;
            }

            $cancelled = true;
        }

        if (!$cancelled) {
            throw new \LogicException('Async operation did not end cancelled.');
        }

        return "[instant={$instantResult->message}] [token={$token2}] cancelled";
    }
}
