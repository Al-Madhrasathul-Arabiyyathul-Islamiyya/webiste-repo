<?php

use App\Models\User;
use App\Policies\UserPolicy;
use App\Policies\ActivityPolicy;
use App\Policies\DownloadPolicy;
use App\Policies\NewsPolicy;
use App\Policies\EventPolicy;
use App\Policies\GalleryPolicy;
use App\Policies\PagePolicy;
use App\Policies\MediaPolicy;
use App\Policies\AnnouncementPolicy;
use App\Policies\RoleTemplatePolicy;
use App\Policies\ResourceRolePolicy;

uses()->group('policy-migration');

test('all policies are registered', function () {
    $expectedPolicies = [
        \App\Models\User::class => UserPolicy::class,
        \App\Models\Activity::class => ActivityPolicy::class,
        \App\Models\Download::class => DownloadPolicy::class,
        \App\Models\News::class => NewsPolicy::class,
        \App\Models\Event::class => EventPolicy::class,
        \App\Models\Gallery::class => GalleryPolicy::class,
        \App\Models\Page::class => PagePolicy::class,
        \App\Models\Announcement::class => AnnouncementPolicy::class,
        \App\Models\RoleTemplate::class => RoleTemplatePolicy::class,
        \App\Models\ResourceRole::class => ResourceRolePolicy::class,
        'media' => MediaPolicy::class,
    ];

    foreach ($expectedPolicies as $model => $expectedPolicy) {
        $registeredPolicy = app('Illuminate\Contracts\Auth\Access\Gate')->getPolicyFor($model);
        
        if ($registeredPolicy) {
            expect(get_class($registeredPolicy))
                ->toBe($expectedPolicy, "Policy for {$model} should be {$expectedPolicy}");
        } else {
            throw new Exception("No policy registered for {$model}");
        }
    }
});

test('database schema supports policies', function () {
    // Verify key tables exist for the permission system
    $tables = [
        'users', 'permissions', 'roles', 'role_has_permissions',
        'model_has_permissions', 'model_has_roles', 'role_templates', 'resource_roles'
    ];

    foreach ($tables as $table) {
        expect(\Schema::hasTable($table))
            ->toBeTrue("Table {$table} should exist for the permission system");
    }
});

test('all controller policies have required methods', function () {
    $policiesWithRequiredMethods = [
        UserPolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        NewsPolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        EventPolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        GalleryPolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        PagePolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        AnnouncementPolicy::class => ['viewAny', 'view', 'create', 'update', 'delete'],
        MediaPolicy::class => ['create', 'update', 'delete'],
    ];

    foreach ($policiesWithRequiredMethods as $policyClass => $requiredMethods) {
        foreach ($requiredMethods as $method) {
            expect(method_exists($policyClass, $method))
                ->toBeTrue("{$policyClass} should have {$method} method for controller authorization");
        }
    }
});
