<?php

return [
    /*
     * The default locale used when creating translations.
     */
    'locale' => 'dv',

    /*
     * The fallback locale used when a translation is missing.
     */
    'fallback_locale' => 'en',

    /*
     * The locales supported by the application.
     */
    'locales' => [
        'dv' => 'Dhivehi',
        'ar' => 'Arabic', 
        'en' => 'English',
    ],

    /*
     * The locale key used to store the locale in the database.
     */
    'locale_key' => 'language',

    /*
     * Use database tables for translations storage.
     */
    'use_property_fallback' => true,

    /*
     * Whether or not to use fallback when a translation is missing.
     */
    'use_fallback' => true,

    /*
     * The model's translatable attributes.
     */
    'translatable_attribute' => 'translations',

    /*
     * Whether or not to automatically purge empty translations.
     */
    'purge_empty_translations' => false,
];