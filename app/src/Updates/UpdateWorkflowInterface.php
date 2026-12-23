<?php

/**
 * This file is part of Temporal package.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Temporal\Samples\Updates;

use Temporal\Samples\Updates\Zonk\State;
use Temporal\Workflow\QueryMethod;
use Temporal\Workflow\ReturnType;
use Temporal\Workflow\UpdateMethod;
use Temporal\Workflow\UpdateValidatorMethod;
use Temporal\Workflow\WorkflowInterface;
use Temporal\Workflow\WorkflowMethod;

#[WorkflowInterface]
interface UpdateWorkflowInterface
{
    #[WorkflowMethod('Zonk.start')]
    #[ReturnType(State::class)]
    public function handle(int $maxTries = 5): State;

    #[UpdateMethod(name: 'rollDices')]
    public function roll(): State;

    #[UpdateValidatorMethod(forUpdate: 'rollDices')]
    public function validateRoll(): void;

    /**
     * Choose scoring dices to set aside
     *
     * @param list<non-empty-string> $colors
     */
    #[UpdateMethod(name: 'chooseDices')]
    public function choose(array $colors): State;

    #[UpdateValidatorMethod(forUpdate: 'chooseDices')]
    public function validateChoose(array $colors): void;

    /**
     * Stop the game and save the score
     *
     * Note: the method has no validator
     */
    #[UpdateMethod]
    public function complete(): State;

    #[QueryMethod]
    public function getState(): State;
}
