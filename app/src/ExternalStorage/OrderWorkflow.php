<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\ExternalStorage;

use Carbon\CarbonInterval;
use Temporal\Activity\ActivityOptions;
use Temporal\Workflow;

class OrderWorkflow implements OrderWorkflowInterface
{
    public function processBatch(string $batchId, int $orderCount): \Generator
    {
        $activity = Workflow::newActivityStub(
            OrderActivityInterface::class,
            ActivityOptions::new()->withStartToCloseTimeout(CarbonInterval::seconds(30)),
        );

        $orders = yield $activity->fetchOrders($batchId, $orderCount);

        return yield $activity->processOrders($batchId, $orders);
    }
}
