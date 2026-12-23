<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\Child;

use Temporal\Workflow;

/**
 * Demonstrates a child workflow. Requires a local instance of the Temporal server to be running.
 */
class ParentWorkflow implements ParentWorkflowInterface
{
    public function greet(string $name): string
    {
        $child = Workflow::newChildWorkflowStub(ChildWorkflow::class);

        // This is a non blocking call that returns immediately.
        // Use $child->greet(name) without Workflow::async to call synchronously.
        $childGreet = Workflow::async(fn() => $child->greet($name));

        // Do something else here.

        return 'Hello ' . $name . ' from parent; ' . $childGreet->await();
    }
}