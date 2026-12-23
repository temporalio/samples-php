<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\Query;

use Temporal\Workflow\QueryMethod;
use Temporal\Workflow\WorkflowInterface;
use Temporal\Workflow\WorkflowMethod;

#[WorkflowInterface]
interface QueryWorkflowInterface
{
    /**
     * @param string $name
     */
    #[WorkflowMethod(name: "QueryWorkflow.createGreeting")]
    public function createGreeting(
        string $name
    ): void;

    #[QueryMethod]
    public function queryGreeting(): string;
}