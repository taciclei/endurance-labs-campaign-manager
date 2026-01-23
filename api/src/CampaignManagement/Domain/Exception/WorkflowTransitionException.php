<?php

declare(strict_types=1);

namespace App\CampaignManagement\Domain\Exception;

/**
 * Exception thrown when a workflow transition cannot be applied.
 */
final class WorkflowTransitionException extends \RuntimeException
{
}
