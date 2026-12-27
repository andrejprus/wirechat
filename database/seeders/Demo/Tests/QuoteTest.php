<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\Tests\DemoTestCase;
use Livewire\Livewire;
use Wirechat\Wirechat\Livewire\Chat\Chat;

uses(DemoTestCase::class);

it('keeps the incoming photo private until approval and shows it in the first reply across surfaces', function () {
    $runner = new DemoRunner;
    $runner->run('seed', ['profile' => 'small', 'reference' => '2025-11-29T18:17:23+02:00']);
    $m = $this->manifest();
    $request = $m->joined('message_request')->where('ownership.fixture', 'request/2')->firstOrFail();
    $recipient = User::findOrFail($request->recipient_id);
    $id = $m->records('message')->where('fixture', 'request/2/introduction/1')->value('record_id');
    $args = ['conversation' => $request->conversation_id, 'panel' => 'test'];
    $chat = Livewire::actingAs($recipient)->test(Chat::class, $args)
        ->assertSeeHtml('dusk="message-attachment-hidden"')
        ->assertDontSeeHtml('dusk="download_attachment_button"')
        ->assertDontSeeHtml('dusk="reply_to_message_button"')
        ->call('acceptMessageRequest')
        ->assertSeeHtml('dusk="download_attachment_button"')
        ->assertSeeHtml('dusk="reply_to_message_button"')
        ->call('setReply', encrypt((int) $id));
    expect($chat->effects['islandFragments'][0])->toContain('dusk="reply-photo-preview"');
    $chat->set('body', 'Спасибо, на фото всё хорошо видно!')->call('sendMessage')
        ->assertHasNoErrors()->assertSeeHtml('dusk="reply-photo-quote"');
    Livewire::test(Chat::class, $args + ['widget' => true])
        ->assertSeeHtml('dusk="reply-photo-quote"')
        ->assertSeeHtml('wire:click="jumpToMessage('.$id.')"');

    // Even an inconsistent imported reply must not expose another chat.
    $foreign = $m->models['conversation']->newQuery()
        ->findOrFail($m->records('conversation')->where('fixture', 'group/1')->value('record_id'));
    $other = $foreign->messages()->create([
        'participant_id' => $foreign->participants()->firstOrFail()->getKey(),
        'body' => 'План другой встречи на четверг',
    ]);
    $chat->get('conversation')->messages()->create([
        'participant_id' => $chat->get('authParticipant')->getKey(),
        'body' => 'Уточню место',
        'reply_id' => $other->getKey(),
    ]);
    Livewire::test(Chat::class, $args)->assertSee('Уточню место')
        ->assertDontSee('План другой встречи на четверг')
        ->assertSeeHtml('dusk="reply-photo-quote"');

    // The real reply now belongs to the tester. Cleanup must leave it intact.
    auth()->guard()->forgetUser();
    expect(fn () => $runner->run('cleanup'))->toThrow(InvalidArgumentException::class)
        ->and($m->models['message']->newQuery()->where('reply_id', $id)->exists())->toBeTrue();
});
