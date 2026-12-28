<?php

namespace Wirechat\Wirechat\Models;

use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;

/**
 * A chat put into a list by itself, such as a group.
 *
 * @property int $id
 * @property int $contact_list_id
 * @property int|string $conversation_id
 */
class ContactListChat extends Model
{
    #[\Override]
    protected $fillable = ['contact_list_id', 'conversation_id'];

    public function __construct(array $attributes = [])
    {
        $this->table = Wirechat::formatTableName('contact_list_chats');

        parent::__construct($attributes);
    }
}
