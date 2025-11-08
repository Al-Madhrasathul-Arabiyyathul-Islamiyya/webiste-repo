<?php

use App\Models\RoleTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('RoleTemplate Model', function () {
    it('can create a role template', function () {
        $roleTemplate = RoleTemplate::factory()->create();
        expect($roleTemplate)->toBeInstanceOf(RoleTemplate::class)
            ->and($roleTemplate->name)->not->toBeEmpty();
    });

    it('can be scoped to active templates', function () {
        RoleTemplate::factory()->count(3)->create(['is_active' => true]);
        RoleTemplate::factory()->count(2)->create(['is_active' => false]);

        expect(RoleTemplate::active()->get())->toHaveCount(3);
    });

    it('can be scoped by category', function () {
        RoleTemplate::factory()->count(3)->create(['category' => 'content']);
        RoleTemplate::factory()->count(2)->create(['category' => 'department']);

        expect(RoleTemplate::category('content')->get())->toHaveCount(3);
    });

    it('can get grouped by category', function () {
        RoleTemplate::factory()->count(2)->create(['category' => 'content', 'is_active' => true]);
        RoleTemplate::factory()->count(1)->create(['category' => 'department', 'is_active' => true]);
        RoleTemplate::factory()->count(1)->create(['category' => 'content', 'is_active' => false]);

        $grouped = RoleTemplate::getGroupedByCategory();
        expect($grouped)->toHaveKey('content')
            ->and($grouped['content'])->toHaveCount(2)
            ->and($grouped)->toHaveKey('department')
            ->and($grouped['department'])->toHaveCount(1);
    });

    it('can check for permission', function () {
        $roleTemplate = RoleTemplate::factory()->create(['permissions' => ['news.create', 'news.edit']]);
        expect($roleTemplate->hasPermission('news.create'))->toBeTrue();
        expect($roleTemplate->hasPermission('news.delete'))->toBeFalse();
    });

    it('can get permission count', function () {
        $roleTemplate = RoleTemplate::factory()->create(['permissions' => ['news.create', 'news.edit']]);
        expect($roleTemplate->permission_count)->toBe(2);
    });
});
