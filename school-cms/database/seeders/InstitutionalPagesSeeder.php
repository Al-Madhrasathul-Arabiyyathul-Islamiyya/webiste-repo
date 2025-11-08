<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

class InstitutionalPagesSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Get the super admin user as the author
        $superAdmin = User::where('email', 'admin@school.mv')->first();
        
        if (!$superAdmin) {
            $this->command->warn('Super admin not found. Creating institutional pages without author.');
        }

        $institutionalPages = [
            [
                'slug' => 'about-us',
                'content_type' => 'institutional',
                'status' => 'published',
                'featured' => true,
                'author_id' => $superAdmin?->id,
                'meta_title' => 'About Al Arabiyya School',
                'meta_description' => 'Learn about Al Arabiyya School, our mission, vision, and commitment to educational excellence.',
                'keywords' => 'about us, school history, education, Al Arabiyya',
                'translations' => [
                    'title' => [
                        'dv' => 'އަޅުގަނޑުމެންގެ ގޮތުން',
                        'ar' => 'حولنا',
                        'en' => 'About Us'
                    ],
                    'excerpt' => [
                        'dv' => 'އަލް-ޢަރަބިއްޔާ މަދްރަސާގެ ތާރީޚާއި، މަޤްޞަދާއި، ރؤޔާ',
                        'ar' => 'تاريخ مدرسة العربية ورؤيتها ورسالتها',
                        'en' => 'Learn about Al Arabiyya School\'s history, mission, and vision'
                    ],
                    'content' => [
                        'dv' => 'އަލް-ޢަރަބިއްޔާ މަދްރަސާ އީ ދިވެހިރާއްޖޭގެ ތަޢުލީމީ ދާއިރާއަށް ހަރުފުން ޓަކައި ތާޒާ ތަކެއް ގެނެސްދޭ މަދްރަސާއެކެވެ.',
                        'ar' => 'مدرسة العربية هي مؤسسة تعليمية رائدة في جمهورية المالديف، تهدف إلى تقديم تعليم عالي الجودة يجمع بين العلوم الشرعية والعلوم العصرية.',
                        'en' => 'Al Arabiyya School is a leading educational institution in the Maldives, dedicated to providing high-quality education that combines Islamic studies with modern academic curricula.'
                    ]
                ]
            ],
            [
                'slug' => 'mission-vision',
                'content_type' => 'institutional',
                'status' => 'published',
                'featured' => true,
                'author_id' => $superAdmin?->id,
                'meta_title' => 'Mission & Vision - Al Arabiyya School',
                'meta_description' => 'Discover our mission to provide quality Islamic education and our vision for nurturing future leaders.',
                'keywords' => 'mission, vision, Islamic education, leadership',
                'translations' => [
                    'title' => [
                        'dv' => 'މަޤްޞަދާއި ރުއްޔާ',
                        'ar' => 'الرسالة والرؤية',
                        'en' => 'Mission & Vision'
                    ],
                    'excerpt' => [
                        'dv' => 'އަޅުގަނޑުމެންގެ މަޤްޞަދާއި ރުއްޔާ',
                        'ar' => 'رسالتنا ورؤيتنا التعليمية',
                        'en' => 'Our educational mission and vision'
                    ],
                    'content' => [
                        'dv' => 'އަޅުގަނޑުމެންގެ މަޤްޞަދު އީ އިސްލާމީ ތަޢުލީމާއި ހަރަކާތެރި ކޮމިއުނިޓީ ރޫޙެއްގެ ތެރޭގައި ތަޢުލީމް ދޭ މަދްރަސާއެއް ހަދައިގަތުމެވެ.',
                        'ar' => 'نهدف إلى تأسيس مؤسسة تعليمية رائدة تقدم تعليماً إسلامياً متميزاً في بيئة مجتمعية متفاعلة.',
                        'en' => 'Our mission is to establish a leading educational institution that provides excellent Islamic education within an active and engaged community environment.'
                    ]
                ]
            ],
            [
                'slug' => 'school-history',
                'content_type' => 'history',
                'status' => 'published',
                'featured' => false,
                'author_id' => $superAdmin?->id,
                'meta_title' => 'School History - Al Arabiyya School',
                'meta_description' => 'The history and founding of Al Arabiyya School in the Maldives.',
                'keywords' => 'history, founding, establishment, timeline',
                'translations' => [
                    'title' => [
                        'dv' => 'މަދްރަސާގެ ތާރީޚް',
                        'ar' => 'تاريخ المدرسة',
                        'en' => 'School History'
                    ],
                    'excerpt' => [
                        'dv' => 'އަލް-ޢަރަބިއްޔާ މަދްރަސާ އަދި އޭގެ ތާރީޚް',
                        'ar' => 'تاريخ تأسيس مدرسة العربية',
                        'en' => 'The founding and history of Al Arabiyya School'
                    ],
                    'content' => [
                        'dv' => 'އަލް-ޢަރަބިއްޔާ މަދްރަސާ ޤާއިމްކޮށްފި އީ ދިވެހިރާއްޖޭގެ ތަޢުލީމީ ދާއިރާއަށް ތާޒާ ތަކެއް ގެނެސްދިނުމަށެވެ.',
                        'ar' => 'تم تأسيس مدرسة العربية لإثراء المشهد التعليمي في جمهورية المالديف وتقديم نموذج متميز في التعليم.',
                        'en' => 'Al Arabiyya School was established to enrich the educational landscape of the Maldives and provide an exemplary model of education.'
                    ]
                ]
            ]
        ];

        foreach ($institutionalPages as $pageData) {
            $translations = $pageData['translations'];
            unset($pageData['translations']);

            // Use updateOrCreate to handle existing records
            $page = Page::updateOrCreate(
                ['slug' => $pageData['slug']],
                $pageData
            );
            
            // Set translations for each language
            foreach ($translations as $field => $languageData) {
                foreach ($languageData as $language => $content) {
                    $page->setTranslation($field, $language, $content);
                }
            }
            
            $page->save();
            
            $this->command->info("Created/updated institutional page: {$page->slug}");
        }

        $this->command->info('Institutional pages seeded successfully!');
    }
}
