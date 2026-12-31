<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Wirechat\Wirechat\Http\Controllers\Ui\Concerns\WritesToOpenChat;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\Posting;
use Wirechat\Wirechat\Support\TemporaryUploads;
use Wirechat\Wirechat\Ui\State\OpenChatWrite;
use Wirechat\Wirechat\Ui\UiResponse;
use Wirechat\Wirechat\Ui\UploadReference;

/**
 * Takes the files of the Vue composer. The route carries the throttle and the disk
 * room check of Livewire's upload route. A file is stored as Livewire stores its
 * temporary uploads, so the send reads it in the same way. No address shows it.
 */
class UploadController
{
    use WritesToOpenChat;

    public function store(Request $request, string $conversation): UiResponse|JsonResponse
    {
        return $this->inChat($conversation, function (OpenChatWrite $chat) use ($request): UiResponse {
            $field = $request->input('field');
            abort_unless(in_array($field, ['media', 'files', 'recording'], true), 422);
            abort_unless(match ($field) {
                'media' => $chat->panel->hasMediaUploads(),
                'files' => $chat->panel->hasFileAttachments(),
                default => $chat->panel->hasVoiceMessages() || $chat->panel->hasVideoMessages(),
            }, 403);

            // Only for somebody who could send it now.
            app(Posting::class)->authorizeSend(
                $chat->panel, $chat->viewer, $chat->conversation, $chat->participant, $chat->receiver, null,
                $chat->peerAccepts(...), $chat->mayPost(...),
            );

            $files = array_values(Arr::wrap($request->file('files')));
            $most = $field === 'recording' ? 1 : $chat->panel->getMaxUploads();
            abort_if($files === [] || ($most !== null && count($files) > $most), 422);
            $this->validateFiles($chat->panel, $field, $files);

            TemporaryUploads::clean();

            return UiResponse::make(['files' => array_map(function (UploadedFile $file) use ($chat, $field): array {
                $path = FileUploadConfiguration::storeTemporaryFile($file, FileUploadConfiguration::disk());
                abort_unless(is_string($path), 507);

                return [
                    'upload' => UploadReference::seal(basename($path), $field, $chat->panel, $chat->viewer),
                    'name' => $file->getClientOriginalName(),
                    'size' => (int) $file->getSize(),
                ];
            }, $files)]);
        });
    }

    /**
     * Livewire's rules of every upload, and the panel's size and types for the field.
     * The contents of a recording are judged as it is sent.
     *
     * @param  list<mixed>  $files
     */
    private function validateFiles(Panel $panel, string $field, array $files): void
    {
        $rules = FileUploadConfiguration::rules();

        array_push($rules, ...match ($field) {
            'media' => ['max:'.$panel->getMediaUploadMaxSize(), 'mimes:'.implode(',', $panel->getMediaUploadMimes())],
            'files' => ['max:'.$panel->getFileMaxUploadSize(), 'mimes:'.implode(',', $panel->getFileMimes())],
            default => ['max:'.max(
                $panel->hasVoiceMessages() ? $panel->getVoiceMessageMaxUploadSize() : 0,
                $panel->hasVideoMessages() ? $panel->getVideoMessageMaxUploadSize() : 0,
            )],
        });

        $attribute = ['attribute' => __(match ($field) {
            'media' => 'wirechat::chat.actions.upload_media.label',
            'files' => 'wirechat::chat.actions.upload_file.label',
            default => 'wirechat::chat.recording.voice_message',
        })];

        Validator::make([$field => $files], [$field.'.*' => $rules], [
            $field.'.*.max' => __('wirechat::validation.max.file', $attribute),
            $field.'.*.mimes' => __('wirechat::validation.mimes', $attribute),
        ])->validate();
    }
}
