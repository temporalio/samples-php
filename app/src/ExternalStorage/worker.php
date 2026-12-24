<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

use Temporal\Samples\ExternalStorage\ExecuteCommand;
use Temporal\Samples\ExternalStorage\OrderActivity;
use Temporal\Samples\ExternalStorage\OrderWorkflow;
use Temporal\WorkerFactory;

ini_set('display_errors', 'stderr');
include __DIR__ . '/../../vendor/autoload.php';

$factory = WorkerFactory::create();
$factory->newWorker(ExecuteCommand::TASK_QUEUE)
    ->registerWorkflowTypes(OrderWorkflow::class)
    ->registerActivity(OrderActivity::class);
$factory->run();
