<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\News;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Download;
use App\Models\RoleTemplate;
use App\Models\ResourceRole;
use App\Policies\UserPolicy;
use App\Policies\ActivityPolicy;
use App\Policies\AnnouncementPolicy;
use App\Policies\NewsPolicy;
use App\Policies\EventPolicy;
use App\Policies\GalleryPolicy;
use App\Policies\PagePolicy;
use App\Policies\DownloadPolicy;
use App\Policies\RoleTemplatePolicy;
use App\Policies\ResourceRolePolicy;
use App\Policies\MediaPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Activity::class => ActivityPolicy::class,
        Announcement::class => AnnouncementPolicy::class,
        News::class => NewsPolicy::class,
        Event::class => EventPolicy::class,
        Gallery::class => GalleryPolicy::class,
        Page::class => PagePolicy::class,
        Download::class => DownloadPolicy::class,
        RoleTemplate::class => RoleTemplatePolicy::class,
        ResourceRole::class => ResourceRolePolicy::class,
        'media' => MediaPolicy::class, // Using string key for media since it's not a specific model
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Super admin gate - bypasses most policy checks but allows specific restrictions
        Gate::before(function ($user, $ability, $arguments = []) {
            if (!$user->hasRole('super_admin')) {
                return null; // Let policies decide
            }

            // Even super admins cannot delete themselves or other super admins
            if ($ability === 'delete' && isset($arguments[0])) {
                $targetUser = $arguments[0];
                if ($targetUser instanceof \App\Models\User) {
                    // Let the policy handle these restrictions
                    return null;
                }
            }

            // Super admin has access to everything else
            return true;
        });
    }
}