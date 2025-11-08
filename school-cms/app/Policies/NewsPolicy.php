<?php

namespace App\Policies;

use App\Models\User;
use App\Models\News;

class NewsPolicy
{
    /**
     * Determine if the user can view news.
     */
    public function viewAny(User $user): bool
    {
        return true; // News are generally viewable by all authenticated users
    }

    /**
     * Determine if the user can view a specific news item.
     */
    public function view(User $user, News $news): bool
    {
        return true; // Individual news items are viewable by all authenticated users
    }

    /**
     * Determine if the user can create news.
     */
    public function create(User $user): bool
    {
        return $user->can('news.create') || 
               $user->can('news.manage');
    }

    /**
     * Determine if the user can update news.
     */
    public function update(User $user, News $news): bool
    {
        // Author can always edit their own news
        if ($news->author_id === $user->id) {
            return true;
        }

        return $user->can('news.edit') || 
               $user->can('news.manage');
    }

    /**
     * Determine if the user can delete news.
     */
    public function delete(User $user, News $news): bool
    {
        // Author can always delete their own news
        if ($news->author_id === $user->id) {
            return true;
        }

        return $user->can('news.delete') || 
               $user->can('news.manage');
    }

    /**
     * Determine if the user can manage news (full access).
     */
    public function manage(User $user): bool
    {
        return $user->can('news.manage');
    }

    /**
     * Determine if the user can publish news.
     */
    public function publish(User $user, News $news): bool
    {
        // Author can publish their own news
        if ($news->author_id === $user->id) {
            return true;
        }

        return $user->can('news.publish') || 
               $user->can('news.manage');
    }
}