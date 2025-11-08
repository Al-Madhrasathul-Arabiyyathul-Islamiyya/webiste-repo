<?php

use App\Models\ResourceRole;
use App\Models\User;
use App\Models\Activity;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('ResourceRole Model', function () {
    it('can create a resource role', function () {
        $resourceRole = ResourceRole::factory()->create();
        expect($resourceRole)->toBeInstanceOf(ResourceRole::class)
            ->and($resourceRole->user_id)->not->toBeNull();
    });

    it('belongs to a user', function () {
        $user = User::factory()->create();
        $resourceRole = ResourceRole::factory()->create(['user_id' => $user->id]);
        expect($resourceRole->user)->toBeInstanceOf(User::class);
    });

    it('belongs to an assigned by user', function () {
        $assignedBy = User::factory()->create();
        $resourceRole = ResourceRole::factory()->create(['assigned_by' => $assignedBy->id]);
        expect($resourceRole->assignedBy)->toBeInstanceOf(User::class);
    });

    it('belongs to a resource', function () {
        $activity = Activity::factory()->create();
        $resourceRole = ResourceRole::factory()->create([
            'resource_id' => $activity->id,
            'resource_type' => Activity::class,
        ]);
        expect($resourceRole->resource)->toBeInstanceOf(Activity::class);
    });

    it('can be scoped by resource type', function () {
        ResourceRole::factory()->count(3)->create(['resource_type' => 'activity']);
        ResourceRole::factory()->count(2)->create(['resource_type' => 'page']);

        expect(ResourceRole::forResourceType('activity')->get())->toHaveCount(3);
    });

    it('can be scoped by specific resource', function () {
        $activity = Activity::factory()->create();
        ResourceRole::factory()->count(3)->create(['resource_id' => $activity->id, 'resource_type' => Activity::class]);
        ResourceRole::factory()->count(2)->create(['resource_id' => Activity::factory()->create()->id, 'resource_type' => Activity::class]);

        expect(ResourceRole::forResource(Activity::class, $activity->id)->get())->toHaveCount(3);
    });

    it('can be scoped to active roles', function () {
        ResourceRole::factory()->create(['expires_at' => now()->addDay()]);
        ResourceRole::factory()->create(['expires_at' => now()->subDay()]);
        ResourceRole::factory()->create(['expires_at' => null]);

        expect(ResourceRole::active()->get())->toHaveCount(2);
    });

    it('can be scoped to expired roles', function () {
        ResourceRole::factory()->create(['expires_at' => now()->addDay()]);
        ResourceRole::factory()->create(['expires_at' => now()->subDay()]);
        ResourceRole::factory()->create(['expires_at' => null]);

        expect(ResourceRole::expired()->get())->toHaveCount(1);
    });

    it('can check if role is expired', function () {
        $expiredRole = ResourceRole::factory()->create(['expires_at' => now()->subDay()]);
        $activeRole = ResourceRole::factory()->create(['expires_at' => now()->addDay()]);

        expect($expiredRole->isExpired())->toBeTrue();
        expect($activeRole->isExpired())->toBeFalse();
    });

    it('can check if role is active', function () {
        $expiredRole = ResourceRole::factory()->create(['expires_at' => now()->subDay()]);
        $activeRole = ResourceRole::factory()->create(['expires_at' => now()->addDay()]);

        expect($expiredRole->isActive())->toBeFalse();
        expect($activeRole->isActive())->toBeTrue();
    });

    it('can get resource identifier', function () {
        $resourceRole = ResourceRole::factory()->create(['resource_id' => 123, 'resource_type' => 'activity']);
        expect($resourceRole->resource_identifier)->toBe(123);

        $resourceRole = ResourceRole::factory()->create(['resource_id' => null, 'resource_identifier' => 'test-slug', 'resource_type' => 'page']);
        expect($resourceRole->resource_identifier)->toBe('test-slug');
    });

    it('can get additional permissions', function () {
        $resourceRole = ResourceRole::factory()->create(['permissions' => ['edit', 'delete']]);
        expect($resourceRole->getAdditionalPermissions())->toBe(['edit', 'delete']);
    });

    it('can check for additional permission', function () {
        $resourceRole = ResourceRole::factory()->create(['permissions' => ['edit', 'delete']]);
        expect($resourceRole->hasAdditionalPermission('edit'))->toBeTrue();
        expect($resourceRole->hasAdditionalPermission('create'))->toBeFalse();
    });

    it('can get description', function () {
        $resourceRole = ResourceRole::factory()->create(['role_type' => 'moderator', 'resource_type' => 'activity', 'resource_id' => 1]);
        expect($resourceRole->description)->toBe('moderator of Activity #1');
    });

    it('can extend expiration', function () {
        $resourceRole = ResourceRole::factory()->create(['expires_at' => now()->addDay()]);
        $newExpiry = now()->addDays(10);
        $resourceRole->extend($newExpiry);
        expect($resourceRole->fresh()->expires_at->format('Y-m-d'))->toBe($newExpiry->format('Y-m-d'));
    });

    it('can make role permanent', function () {
        $resourceRole = ResourceRole::factory()->create(['expires_at' => now()->addDay()]);
        $resourceRole->makePermanent();
        expect($resourceRole->fresh()->expires_at)->toBeNull();
    });
});
