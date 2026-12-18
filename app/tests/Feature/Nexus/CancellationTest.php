<?php

declare(strict_types=1);

namespace App\Tests\Feature\Nexus;

use Temporal\Samples\Nexus\Service\Language;
use Temporal\Samples\NexusCancellation\Caller\CallerWorker;
use Temporal\Samples\NexusCancellation\Caller\HelloCallerWorkflow;
use Temporal\Workflow\WorkflowExecution;

/**
 * End-to-end run of the NexusCancellation sample flow: fan out the same
 * operation in five languages, keep the first reply, cancel the rest.
 */
final class CancellationTest extends NexusTestCase
{
    public const TASK_QUEUE = 'nexus-test-cancellation';
    public const ENDPOINT_NAME = CallerWorker::ENDPOINT_NAME;

    public function testFirstReplyWinsAndOthersAreCancelled(): void
    {
        $workflow = $this->newCaller(HelloCallerWorkflow::class);
        $run = $this->workflowClient->start($workflow, 'Nexus');

        self::assertContains($run->getResult('string'), [
            'Hello Nexus 👋',
            'Bonjour Nexus 👋',
            'Hallo Nexus 👋',
            '¡Hola! Nexus 👋',
            'Merhaba Nexus 👋',
        ]);

        [$completedBeforeCancel, $cancelRequests] = $this->countOperationOutcomes($run->getExecution());

        self::assertGreaterThanOrEqual(1, $completedBeforeCancel);
        self::assertSame(\count(Language::cases()) - $completedBeforeCancel, $cancelRequests);
    }

    /**
     * @return array{int, int}
     */
    private function countOperationOutcomes(WorkflowExecution $execution): array
    {
        $completedBeforeCancel = 0;
        $cancelRequests = 0;
        foreach ($this->workflowClient->getWorkflowHistory($execution) as $event) {
            if ($event->hasNexusOperationCancelRequestedEventAttributes()) {
                ++$cancelRequests;
            }
            if ($cancelRequests === 0 && $event->hasNexusOperationCompletedEventAttributes()) {
                ++$completedBeforeCancel;
            }
        }

        return [$completedBeforeCancel, $cancelRequests];
    }
}
