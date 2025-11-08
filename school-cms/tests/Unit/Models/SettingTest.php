<?php

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Setting Model', function () {
    it('can create non-translatable setting', function () {
        $setting = Setting::setValue('contact', 'phone', '+960 330-5500');
        
        expect($setting->group)->toBe('contact')
            ->and($setting->key)->toBe('phone')
            ->and($setting->value)->toBe('+960 330-5500')
            ->and($setting->is_translatable)->toBeFalse();
    });

    it('can create translatable setting', function () {
        $setting = Setting::setValue('school', 'name', 'Test School', 'en');
        
        expect($setting->group)->toBe('school')
            ->and($setting->key)->toBe('name')
            ->and($setting->is_translatable)->toBeTrue()
            ->and($setting->getTranslation('name', 'en'))->toBe('Test School');
    });

    it('getValue returns correct values', function () {
        // Non-translatable
        Setting::setValue('contact', 'email', 'test@school.mv');
        expect(Setting::getValue('contact', 'email'))->toBe('test@school.mv');
        
        // Translatable
        Setting::setValue('school', 'name', 'English Name', 'en');
        expect(Setting::getValue('school', 'name', 'en'))->toBe('English Name');
    });

    it('getValue returns default for non-existent settings', function () {
        expect(Setting::getValue('non_existent', 'key', null, 'default_value'))
            ->toBe('default_value');
    });

    it('can set and retrieve translatable settings in multiple languages', function () {
        Setting::setTranslated('school', 'vision', 'en', 'To educate future leaders');
        Setting::setTranslated('school', 'vision', 'dv', 'މާތް ތަޢުލީމް ދިނުން');
        Setting::setTranslated('school', 'vision', 'ar', 'تعليم القادة المستقبليين');
        
        expect(Setting::getTranslated('school', 'vision', 'en'))->toBe('To educate future leaders')
            ->and(Setting::getTranslated('school', 'vision', 'dv'))->toBe('މާތް ތަޢުލީމް ދިނުން')
            ->and(Setting::getTranslated('school', 'vision', 'ar'))->toBe('تعليم القادة المستقبليين');
    });

    it('getGroupTranslated returns all settings for a group', function () {
        // Create mixed translatable and non-translatable settings
        Setting::setTranslated('contact', 'address', 'en', 'Malé, Maldives');
        Setting::setValue('contact', 'phone', '+960 330-5500');
        Setting::setValue('contact', 'email', 'info@school.mv');
        
        $contactSettings = Setting::getGroupTranslated('contact', 'en');
        
        expect($contactSettings)->toHaveKey('address')
            ->and($contactSettings)->toHaveKey('phone')
            ->and($contactSettings)->toHaveKey('email')
            ->and($contactSettings['address'])->toBe('Malé, Maldives')
            ->and($contactSettings['phone'])->toBe('+960 330-5500')
            ->and($contactSettings['email'])->toBe('info@school.mv');
    });

    it('updating translatable setting updates existing record', function () {
        Setting::setTranslated('school', 'motto', 'en', 'Original Motto');
        $originalCount = Setting::count();
        
        Setting::setTranslated('school', 'motto', 'en', 'Updated Motto');
        $newCount = Setting::count();
        
        expect($newCount)->toBe($originalCount)
            ->and(Setting::getTranslated('school', 'motto', 'en'))->toBe('Updated Motto');
    });

    it('settings have proper database structure', function () {
        $setting = Setting::setValue('test', 'key', 'value');
        
        expect($setting->exists)->toBeTrue()
            ->and($setting->id)->not->toBeNull()
            ->and($setting->created_at)->not->toBeNull()
            ->and($setting->updated_at)->not->toBeNull();
    });

    it('group and key combination is unique', function () {
        Setting::setValue('test', 'unique_key', 'first_value');
        
        // Setting same group/key should update, not create new
        $setting2 = Setting::setValue('test', 'unique_key', 'second_value');
        
        expect(Setting::where('group', 'test')->where('key', 'unique_key')->count())
            ->toBe(1)
            ->and(Setting::getValue('test', 'unique_key'))->toBe('second_value');
    });

    it('scope group works correctly', function () {
        Setting::setValue('group1', 'key1', 'value1');
        Setting::setValue('group1', 'key2', 'value2');
        Setting::setValue('group2', 'key1', 'value3');
        
        $group1Settings = Setting::group('group1')->get();
        
        expect($group1Settings)->toHaveCount(2)
            ->and($group1Settings->pluck('key')->toArray())->toEqual(['key1', 'key2']);
    });

    it('handles null and empty values correctly', function () {
        Setting::setValue('test', 'null_value', null);
        Setting::setValue('test', 'empty_value', '');
        
        expect(Setting::getValue('test', 'null_value'))->toBeNull()
            ->and(Setting::getValue('test', 'empty_value'))->toBe('');
    });

    it('handles special characters and unicode', function () {
        $dhivehiText = 'ދިވެހި އަކުރު';
        $arabicText = 'النص العربي';
        $specialChars = 'Special @#$%^&*() characters';
        
        Setting::setTranslated('test', 'dhivehi', 'dv', $dhivehiText);
        Setting::setTranslated('test', 'arabic', 'ar', $arabicText);
        Setting::setValue('test', 'special', $specialChars);
        
        expect(Setting::getTranslated('test', 'dhivehi', 'dv'))->toBe($dhivehiText)
            ->and(Setting::getTranslated('test', 'arabic', 'ar'))->toBe($arabicText)
            ->and(Setting::getValue('test', 'special'))->toBe($specialChars);
    });

    it('firstOrCreate behavior works correctly', function () {
        $initialCount = Setting::count();
        
        // First call should create
        $setting1 = Setting::setValue('test', 'first_or_create', 'initial_value');
        expect(Setting::count())->toBe($initialCount + 1);
        
        // Second call should update existing
        $setting2 = Setting::setValue('test', 'first_or_create', 'updated_value');
        expect(Setting::count())->toBe($initialCount + 1)
            ->and($setting1->id)->toBe($setting2->id)
            ->and(Setting::getValue('test', 'first_or_create'))->toBe('updated_value');
    });
});
