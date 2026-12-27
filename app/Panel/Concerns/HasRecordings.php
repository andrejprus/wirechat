<?php

namespace Wirechat\Wirechat\Panel\Concerns;

use Closure;

/**
 * Recorded voice and video messages. Both are off by default and independent of
 * attachments(). Sizes are kilobytes and durations seconds. The application's
 * temporary upload rule and PHP limits also apply.
 */
trait HasRecordings
{
    protected bool|Closure $voiceMessages = false;

    protected bool|Closure $videoMessages = false;

    protected int|Closure $voiceMessageMaxDuration = 300;

    protected int|Closure $videoMessageMaxDuration = 120;

    protected int|Closure $voiceMessageMaxUploadSize = 12288;

    protected int|Closure $videoMessageMaxUploadSize = 51200;

    /** Video files that can be chosen or dropped when media attachments are off. */
    protected array|Closure $videoMessageMimes = ['mp4', 'mov', 'webm'];

    public function voiceMessages(bool|Closure $condition = true): static
    {
        $this->voiceMessages = $condition;

        return $this;
    }

    public function videoMessages(bool|Closure $condition = true): static
    {
        $this->videoMessages = $condition;

        return $this;
    }

    public function voiceMessageMaxDuration(int|Closure $seconds): static
    {
        $this->voiceMessageMaxDuration = $seconds;

        return $this;
    }

    public function videoMessageMaxDuration(int|Closure $seconds): static
    {
        $this->videoMessageMaxDuration = $seconds;

        return $this;
    }

    public function voiceMessageMaxUploadSize(int|Closure $size): static
    {
        $this->voiceMessageMaxUploadSize = $size;

        return $this;
    }

    public function videoMessageMaxUploadSize(int|Closure $size): static
    {
        $this->videoMessageMaxUploadSize = $size;

        return $this;
    }

    public function videoMessageMimes(array|Closure $mimes): static
    {
        $this->videoMessageMimes = $mimes;

        return $this;
    }

    public function hasVoiceMessages(): bool
    {
        return (bool) $this->evaluate($this->voiceMessages);
    }

    public function hasVideoMessages(): bool
    {
        return (bool) $this->evaluate($this->videoMessages);
    }

    public function getVoiceMessageMaxDuration(): int
    {
        return max(1, (int) $this->evaluate($this->voiceMessageMaxDuration));
    }

    public function getVideoMessageMaxDuration(): int
    {
        return max(1, (int) $this->evaluate($this->videoMessageMaxDuration));
    }

    public function getVoiceMessageMaxUploadSize(): int
    {
        return (int) $this->evaluate($this->voiceMessageMaxUploadSize);
    }

    public function getVideoMessageMaxUploadSize(): int
    {
        return (int) $this->evaluate($this->videoMessageMaxUploadSize);
    }

    /** @return array<int, string> */
    public function getVideoMessageMimes(): array
    {
        return (array) $this->evaluate($this->videoMessageMimes);
    }

    /** Whether photos or videos can be chosen or dropped. */
    public function hasMediaUploads(): bool
    {
        return $this->hasMediaAttachments() || ($this->hasVideoMessages() && $this->getVideoMessageMimes() !== []);
    }

    /** @return array<int, string> */
    public function getMediaUploadMimes(): array
    {
        return match (true) {
            $this->hasMediaAttachments() => $this->getMediaMimes() ?? [],
            $this->hasMediaUploads() => $this->getVideoMessageMimes(),
            default => [],
        };
    }

    public function getMediaUploadMaxSize(): ?int
    {
        return $this->hasMediaAttachments() || ! $this->hasVideoMessages()
            ? $this->getMediaMaxUploadSize()
            : $this->getVideoMessageMaxUploadSize();
    }
}
