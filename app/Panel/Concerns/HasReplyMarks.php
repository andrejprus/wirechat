<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasReplyMarks
{
    protected bool|Closure $replyMarks = false;

    /**
     * Let authors mark their own messages as needing a reply. The mark goes
     * once somebody else answers.
     */
    public function replyMarks(bool|Closure $condition = true): static
    {
        $this->replyMarks = $condition;

        return $this;
    }

    public function hasReplyMarks(): bool
    {
        return (bool) $this->evaluate($this->replyMarks);
    }
}
