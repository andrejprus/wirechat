<?php

namespace Wirechat\Wirechat\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'type' => ConversationType::PRIVATE,
        ];
    }

    public function withParticipants(array $models, ?ParticipantRole $role = null): Factory
    {
        return $this->afterCreating(function (Conversation $conversation) use ($models, $role) {

            $role = $role ?: ParticipantRole::OWNER;

            foreach ($models as $key => $model) {

                Participant::factory()->create([
                    'conversation_id' => $conversation->id,
                    'participantable_id' => $model->id,
                    'participantable_type' => $model->getMorphClass(),
                    'role' => $role,
                ]);

            }
        });

    }
}
