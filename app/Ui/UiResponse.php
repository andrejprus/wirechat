<?php

namespace Wirechat\Wirechat\Ui;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use stdClass;
use Wirechat\Wirechat\Support\Enums\ToastType;

/**
 * The answer of an endpoint: its data, and what the page is asked to do with it,
 * which dispatch() and redirect() did in a component. An endpoint always answers
 * with it: the screen takes anything but JSON for a page that is out of date.
 */
final class UiResponse implements Responsable
{
    /** Private data: no cache keeps it. */
    public const array HEADERS = ['Cache-Control' => 'no-store, private'];

    /** @var list<array<string, string|null>> */
    private array $toasts = [];

    /** @var list<array{name: string, detail: object|array<mixed>, to: string|null}> */
    private array $events = [];

    private ?string $redirect = null;

    /** @param  array<mixed>|object  $data */
    private function __construct(private readonly array|object $data) {}

    /** @param  array<mixed>|object  $data  as an allow-listed resource gives it */
    public static function make(array|object $data = []): self
    {
        return new self($data);
    }

    /** As Concerns\SendsToasts::notifyDone(): once, after the change is written, with translated texts. */
    public function toast(string $message, ?string $title = null, ?string $emoji = null, ToastType $type = ToastType::Success, ?string $key = null): self
    {
        $this->toasts[] = ['type' => $type->value, 'message' => $message, 'title' => $title, 'emoji' => $emoji, 'key' => $key];

        return $this;
    }

    /**
     * An event for the page. With $to only the Livewire components of that name hear it.
     *
     * @param  array<mixed>  $detail
     */
    public function event(string $name, array $detail = [], ?string $to = null): self
    {
        $this->events[] = ['name' => $name, 'detail' => $detail === [] ? new stdClass : $detail, 'to' => $to];

        return $this;
    }

    public function redirect(string $address): self
    {
        $this->redirect = $address;

        return $this;
    }

    public function toResponse($request): JsonResponse
    {
        return new JsonResponse([
            'data' => $this->data === [] ? new stdClass : $this->data,
            'effects' => ['toasts' => $this->toasts, 'events' => $this->events, 'redirect' => $this->redirect],
        ], 200, self::HEADERS);
    }
}
