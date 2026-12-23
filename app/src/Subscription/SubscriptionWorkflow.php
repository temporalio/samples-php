<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\Subscription;

use Carbon\CarbonInterval;
use Temporal\Activity\ActivityOptions;
use Temporal\Exception\Failure\CanceledFailure;
use Temporal\Workflow;

/**
 * Demonstrates long running process to represent user subscription process.
 */
class SubscriptionWorkflow implements SubscriptionWorkflowInterface
{
    private $account;

    public function __construct()
    {
        $this->account = Workflow::newActivityStub(
            AccountActivityInterface::class,
            ActivityOptions::new()
                ->withScheduleToCloseTimeout(CarbonInterval::seconds(2))
        );
    }

    public function subscribe(string $userID): void
    {
        $this->account->sendWelcomeEmail($userID);

        try {
            $trialPeriod = true;
            while (true) {
                // Lower period duration to observe workflow behaviour
                Workflow::timer(CarbonInterval::days(30));

                if ($trialPeriod) {
                    $this->account->sendEndOfTrialEmail($userID);
                    $trialPeriod = false;
                    continue;
                }

                $this->account->chargeMonthlyFee($userID);
                $this->account->sendMonthlyChargeEmail($userID);
            }
        } catch (CanceledFailure $e) {
            Workflow::asyncDetached(
                function () use ($userID): void {
                    $this->account->processSubscriptionCancellation($userID);
                    $this->account->sendSorryToSeeYouGoEmail($userID);
                }
            )->await();
        }
    }
}
