<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeder.
     * 
     * Seeds the settings table with default school information
     * supporting multilingual content (Dhivehi, Arabic, English)
     */
    public function run(): void
    {
        // School Information (Translatable)
        $this->createTranslatableSetting('school', 'name', [
            'en' => 'Al Madhrasathul Arabiyyathul Islamiyya',
            'dv' => 'އަލް މަދްރަސަތުލް ޢަރަބިއްޔަތުލް އިސްލާމިއްޔާ',
            'ar' => 'المدرسة العربية الإسلامية',
        ]);

        $this->createTranslatableSetting('school', 'vision', [
            'en' => 'To build a nation with knowledgeable citizens, skillful and ingrained in principles and philosophies of Islam.',
            'dv' => 'ޢިލްމާ ހުރި، ހުނަރުވެރި، އިސްލާމީ އަސާސް އަދި ތަސައްވުރުތަކުގައި ވާ ރައްޔިތުންގެ ގައުމެއް އުފެއްދުން.',
            'ar' => 'بناء أمة من المواطنين المتعلمين والمهرة والمتجذرين في مبادئ وفلسفات الإسلام.',
        ]);

        $this->createTranslatableSetting('school', 'mission', [
            'en' => 'Bringing up a generation dutiful to the nation and devoted to the Arab-Islamic guidance and principles.',
            'dv' => 'ގައުމަށް އިޚްލާސްތެރި، އިސްލާމީ-އަރަބި މާތިތަކާ އަސާސްތަކަށް ތަބަޢަ ގޮތަށް ގުޅުންހުރި ޢަދަދެއް ތަރްބިޔާ ކުރުން.',
            'ar' => 'تربية جيل وطني مخلص للأمة ومتفاني للإرشاد العربي الإسلامي والمبادئ.',
        ]);

        // Contact Information (Translatable)
        $this->createTranslatableSetting('contact', 'address', [
            'en' => 'Malé 20026, Republic of Maldives',
            'dv' => 'މާލެ 20026، ދިވެހިރާއްޖެ',
            'ar' => 'ماليه 20026، جمهورية المالديف',
        ]);

        $this->createTranslatableSetting('contact', 'description', [
            'en' => 'Al Madhrasathul Arabiyyathul Islamiyya is a leading Islamic educational institution in the Maldives, committed to providing quality education rooted in Islamic values.',
            'dv' => 'އަލް މަދްރަސަތުލް ޢަރަބިއްޔަތުލް އިސްލާމިއްޔާ އީ ދިވެހިރާއްޖޭގެ ކުރީގާ އިސްލާމީ ތަޢްލީމީ މުއައްސަސާއެއް.',
            'ar' => 'المدرسة العربية الإسلامية هي مؤسسة تعليمية إسلامية رائدة في جزر المالديف ملتزمة بتوفير تعليم عالي الجودة.',
        ]);

        // Contact Details (Non-translatable)
        Setting::setValue('contact', 'phone', '+960 330-5500');
        Setting::setValue('contact', 'email', 'info@arabiyya.edu.mv');
        Setting::setValue('contact', 'fax', '+960 330-5501');

        // Social Media (Non-translatable)
        Setting::setValue('social', 'facebook', 'https://facebook.com/arabiyya.edu.mv');
        Setting::setValue('social', 'twitter', 'https://twitter.com/arabiyya_edu');
        Setting::setValue('social', 'instagram', 'https://instagram.com/arabiyya.edu.mv');
        Setting::setValue('social', 'youtube', 'https://youtube.com/arabiyyaedu');

        // System Configuration (Non-translatable)
        Setting::setValue('system', 'timezone', 'Indian/Maldives');
        Setting::setValue('system', 'language_default', 'dv');
        Setting::setValue('system', 'languages_enabled', 'dv,ar,en');
        Setting::setValue('system', 'site_maintenance', 'false');

        $this->command->info('Settings seeded successfully with multilingual school information.');
    }

    /**
     * Create a translatable setting with multiple language values
     */
    private function createTranslatableSetting(string $group, string $key, array $translations): void
    {
        $setting = Setting::create([
            'group' => $group,
            'key' => $key,
            'is_translatable' => true,
        ]);

        foreach ($translations as $locale => $value) {
            $setting->setTranslation($key, $locale, $value);
        }

        $setting->save();
    }
}
