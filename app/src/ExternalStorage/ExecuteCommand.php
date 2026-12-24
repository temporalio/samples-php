<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\ExternalStorage;

use Aws\S3\S3Client;
use Carbon\CarbonInterval;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Temporal\Client\ClientOptions;
use Temporal\Client\WorkflowClient;
use Temporal\Client\WorkflowOptions;
use Temporal\DataConverter\ExternalStorage\ExternalStorageOptions;
use Temporal\DataConverter\ExternalStorage\S3\AwsS3Client;
use Temporal\DataConverter\ExternalStorage\S3\S3StorageDriver;
use Temporal\SampleUtils\Command;

class ExecuteCommand extends Command
{
    public const TASK_QUEUE = 'external-storage';

    protected const NAME = 'external-storage';
    protected const DESCRIPTION = 'Execute ExternalStorage\OrderWorkflow with payloads stored in S3';

    private const ORDER_COUNT = 1000;
    private const REFERENCE_TYPE = 'temporal.api.sdk.v1.ExternalStorageReference';

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $client = WorkflowClient::create(
            $this->workflowClient->getServiceClient(),
            (new ClientOptions())->withExternalStorage(new ExternalStorageOptions([self::s3Driver()])),
        );
        $workflow = $client->newWorkflowStub(
            OrderWorkflowInterface::class,
            WorkflowOptions::new()
                ->withTaskQueue(self::TASK_QUEUE)
                ->withWorkflowExecutionTimeout(CarbonInterval::minute()),
        );
        $batchId = 'BATCH-' . \date('Ymd-His');

        $output->writeln(\sprintf(
            'Starting <comment>OrderWorkflow</comment> for batch %s with %d orders...',
            $batchId,
            self::ORDER_COUNT,
        ));
        $run = $client->start($workflow, $batchId, self::ORDER_COUNT);
        $output->writeln(\sprintf('Started: WorkflowID=<fg=magenta>%s</fg=magenta>', $run->getExecution()->getID()));
        $output->writeln(\sprintf("Result:\n<info>%s</info>", $run->getResult()));

        $output->writeln('Activity results in the workflow history:');
        $activityTypes = [];
        foreach ($client->getWorkflowHistory($run->getExecution()) as $event) {
            $scheduled = $event->getActivityTaskScheduledEventAttributes();
            if ($scheduled !== null) {
                $activityTypes[$event->getEventId()] = $scheduled->getActivityType()->getName();
                continue;
            }

            $completed = $event->getActivityTaskCompletedEventAttributes();
            if ($completed === null) {
                continue;
            }

            $payload = $completed->getResult()->getPayloads()[0];
            $output->writeln(\sprintf(
                "\t%s: %d bytes, %s",
                $activityTypes[$completed->getScheduledEventId()],
                \strlen($payload->serializeToString()),
                ($payload->getMetadata()['messageType'] ?? null) === self::REFERENCE_TYPE ? 'a reference to S3' : 'inline',
            ));
        }

        return self::SUCCESS;
    }

    private static function s3Driver(): S3StorageDriver
    {
        $config = ['region' => \getenv('AWS_REGION') ?: 'us-east-1'];
        $endpoint = \getenv('S3_ENDPOINT');
        if (\is_string($endpoint) && $endpoint !== '') {
            $config['endpoint'] = $endpoint;
            $config['use_path_style_endpoint'] = true;
        }

        return new S3StorageDriver(new AwsS3Client(new S3Client($config)), \getenv('S3_BUCKET') ?: 'temporal-payloads');
    }
}
