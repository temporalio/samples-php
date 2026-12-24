<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\ExternalStorage;

class OrderActivity implements OrderActivityInterface
{
    private const NOTES = 'Fragile. Keep upright, deliver to the back door and call the customer 30 minutes before arrival.';

    public function fetchOrders(string $batchId, int $orderCount): array
    {
        $orders = [];
        for ($i = 1; $i <= $orderCount; $i++) {
            $orders[] = [
                'id' => \sprintf('%s-%05d', $batchId, $i),
                'customer' => \sprintf('Customer %d, %d Main Street, Springfield', $i, $i * 7),
                'items' => [
                    ['sku' => 'SKU-' . ($i % 97), 'quantity' => $i % 5 + 1, 'weight' => ($i % 13 + 1) * 0.5],
                    ['sku' => 'SKU-' . ($i % 89), 'quantity' => $i % 3 + 1, 'weight' => ($i % 7 + 1) * 0.25],
                ],
                'notes' => self::NOTES,
            ];
        }

        return $orders;
    }

    public function processOrders(string $batchId, array $orders): string
    {
        $weight = 0.0;
        foreach ($orders as $order) {
            foreach ($order['items'] as $item) {
                $weight += $item['quantity'] * $item['weight'];
            }
        }

        return \sprintf('Batch %s: %d orders processed, total weight %.1f kg', $batchId, \count($orders), $weight);
    }
}
