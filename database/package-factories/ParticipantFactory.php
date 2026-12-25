<?php

namespace Wirechat\Wirechat\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Wirechat\Wirechat\Enums\ParticipantRole;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Participant;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    #[\Override]
    protected $model = Participant::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'role' => ParticipantRole::PARTICIPANT,
            'participantable_id' => User::factory(),
            'participantable_type' => function (array $attributes) {
                return User::find($attributes['participantable_id'])->getMorphClass();
            },
        ];
    }
}
