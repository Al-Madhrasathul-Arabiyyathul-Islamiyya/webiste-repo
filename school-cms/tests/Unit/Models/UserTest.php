<?php

use App\Models\User;
use App\Models\Activity;
use App\Models\ResourceRole;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('User Model', function () {
    it('can create a user', function () {
        $user = User::factory()->create();
        expect($user)->toBeInstanceOf(User::class)
            ->and($user->email)->not->toBeEmpty();
    });

    it('has multilingual name and designation', function () {
        $user = User::factory()->create([
            'name' => [
                'en' => 'English Name',
                'dv' => 'ދިވެހި ނަން',
                'ar' => 'الاسم العربي',
            ],
            'designation' => [
                'en' => 'English Designation',
                'dv' => 'ދިވެހި މަޤާމް',
                'ar' => 'المسمى الوظيفي العربي',
            ],
        ]);

        expect($user->name)->toBe('English Name'); // Default locale is en
        app()->setLocale('dv');
        expect($user->name)->toBe('ދިވެހި ނަން');
        app()->setLocale('ar');
        expect($user->name)->toBe('الاسم العربي');

        app()->setLocale('en');
        expect($user->designation)->toBe('English Designation');
    });

    it('can get name in specific locale', function () {
        $user = User::factory()->create([
            'name' => [
                'en' => 'English Name',
                'dv' => 'ދިވެހި ނަން',
            ],
        ]);

        expect($user->getNameInLocale('en'))->toBe('English Name');
        expect($user->getNameInLocale('dv'))->toBe('ދިވެހި ނަން');
        expect($user->getNameInLocale('fr'))->toBe('ދިވެހި ނަން'); // Fallback to dv
    });

    it('can get designation in specific locale', function () {
        $user = User::factory()->create([
            'designation' => [
                'en' => 'English Designation',
                'dv' => 'ދިވެހި މަޤާމް',
            ],
        ]);

        expect($user->getDesignation('en'))->toBe('English Designation');
        expect($user->getDesignation('dv'))->toBe('ދިވެހި މަޤާމް');
        expect($user->getDesignation('fr'))->toBe('ދިވެހި މަޤާމް'); // Fallback to dv
    });

    it('has many news', function () {
        $user = User::factory()->create();
        expect($user->news)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many events', function () {
        $user = User::factory()->create();
        expect($user->events)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many moderated activities', function () {
        $user = User::factory()->create();
        expect($user->moderatedActivities)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('has many resource roles', function () {
        $user = User::factory()->create();
        expect($user->resourceRoles)->toBeInstanceOf(\Illuminate\Database\Eloquent\Collection::class);
    });

    it('can be scoped to active users', function () {
        // Clear existing users to ensure test isolation
        User::query()->delete();
        
        User::factory()->count(3)->create(['is_active' => true]);
        User::factory()->count(2)->create(['is_active' => false]);

        expect(User::active()->get())->toHaveCount(3);
        expect(User::count())->toBe(5); // Total users
    });

    it('can check if user has resource roles', function () {
        $user = User::factory()->create();
        expect($user->hasResourceRoles())->toBeFalse();

        ResourceRole::factory()->create(['user_id' => $user->id]);
        expect($user->hasResourceRoles())->toBeTrue();
    });

    it('can get resource roles for specific type', function () {
        $user = User::factory()->create();
        ResourceRole::factory()->count(2)->create(['user_id' => $user->id, 'resource_type' => 'activity']);
        ResourceRole::factory()->count(1)->create(['user_id' => $user->id, 'resource_type' => 'page']);

        expect($user->getResourceRolesForType('activity'))->toHaveCount(2);
        expect($user->getResourceRolesForType('page'))->toHaveCount(1);
    });

    it('can check if user has specific resource role', function () {
        $user = User::factory()->create();
        $activity = Activity::factory()->create();
        ResourceRole::factory()->create(['user_id' => $user->id, 'resource_type' => 'activity', 'resource_id' => $activity->id, 'role_type' => 'moderator']);

        expect($user->hasResourceRole('activity', $activity->id))->toBeTrue();
        expect($user->hasResourceRole('activity', $activity->id, 'moderator'))->toBeTrue();
        expect($user->hasResourceRole('activity', $activity->id, 'admin'))->toBeFalse();
    });

    it('can get specific resource role', function () {
        $user = User::factory()->create();
        $activity = Activity::factory()->create();
        $resourceRole = ResourceRole::factory()->create(['user_id' => $user->id, 'resource_type' => 'activity', 'resource_id' => $activity->id]);

        expect($user->getResourceRole('activity', $activity->id)->id)->toBe($resourceRole->id);
    });
});
