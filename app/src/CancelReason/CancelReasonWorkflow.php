<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\CancelReason;

use Temporal\Exception\Failure\CanceledFailure;
use Temporal\Workflow;

class CancelReasonWorkflow implements CancelReasonWorkflowInterface
{
    public function waitForCancel()
    {
        try {
            yield Workflow::await(static fn(): bool => false);
        } catch (CanceledFailure $e) {
            return sprintf('Canceled with reason: %s', $e->getOriginalMessage());
        }
    }
}
