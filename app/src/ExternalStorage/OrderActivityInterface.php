<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\ExternalStorage;

use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityMethod;

#[ActivityInterface(prefix: 'ExternalStorage.')]
interface OrderActivityInterface
{
    #[ActivityMethod(name: 'FetchOrders')]
    public function fetchOrders(string $batchId, int $orderCount): array;

    #[ActivityMethod(name: 'ProcessOrders')]
    public function processOrders(string $batchId, array $orders): string;
}
