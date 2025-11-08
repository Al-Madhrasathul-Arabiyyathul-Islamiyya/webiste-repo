<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Event;

class EventPolicy
{
    /**
     * Determine if the user can view events.
     */
    public function viewAny(User $user): bool
    {
        return true; // Events are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific event.
     */
    public function view(User $user, Event $event): bool
    {
        return true; // Individual events are viewable by all authenticated users
    }

    /**
     * Determine if the user can create events.
     */
    public function create(User $user): bool
    {
        return $user->can('events.create') || 
               $user->can('events.manage');
    }

    /**
     * Determine if the user can update events.
     */
    public function update(User $user, Event $event): bool
    {
        // Author can always edit their own event
        if ($event->author_id === $user->id) {
            return true;
        }

        return $user->can('events.edit') || 
               $user->can('events.manage');
    }

    /**
     * Determine if the user can delete events.
     */
    public function delete(User $user, Event $event): bool
    {
        // Author can always delete their own event
        if ($event->author_id === $user->id) {
            return true;
        }

        return $user->can('events.delete') || 
               $user->can('events.manage');
    }

    /**
     * Determine if the user can manage events (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('events.manage');
    }

    /**
     * Determine if the user can publish events.
     */
    public function publish(User $user, Event $event): bool
    {
        // Author can publish their own event
        if ($event->author_id === $user->id) {
            return true;
        }

        return $user->can('events.publish') || 
               $user->can('events.manage');
    }
}