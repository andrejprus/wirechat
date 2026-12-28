<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

trait HasMessageLinks
{
    protected bool|Closure $parseMessageUrls = false;

    protected bool|Closure $warnAboutExternalLinks = false;

    /**
     * Enable or disable URL parsing/linkification in message bodies.
     */
    public function parseMessageUrls(bool|Closure $condition = true): static
    {
        $this->parseMessageUrls = $condition;

        return $this;
    }

    public function canParseMessageUrls(): bool
    {
        return (bool) $this->evaluate($this->parseMessageUrls);
    }

    /**
     * Show where a link to another site leads, and ask, before it opens.
     */
    public function warnAboutExternalLinks(bool|Closure $condition = true): static
    {
        $this->warnAboutExternalLinks = $condition;

        return $this;
    }

    public function warnsAboutExternalLinks(): bool
    {
        return (bool) $this->evaluate($this->warnAboutExternalLinks);
    }
}
