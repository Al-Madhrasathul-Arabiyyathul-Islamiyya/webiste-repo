<?php

namespace Database\Seeders;

use App\Models\Lookups\ActivityType;
use App\Models\Lookups\ContentStatus;
use App\Models\Lookups\AnnouncementPriority;
use App\Models\Lookups\AnnouncementType;
use App\Models\Lookups\AudienceType;
use App\Models\Lookups\DownloadCategory;
use App\Models\Lookups\DownloadFileType;
use App\Models\Lookups\EventStatus;
use App\Models\Lookups\GalleryCategory;
use App\Models\Lookups\NewsCategory;
use App\Models\Lookups\PageContentType;
use App\Models\Lookups\ActivityPostType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LookupTablesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (ActivityType::first() === null) {
            DB::table('activity_types')->insert([
                ['name' => 'club', 'display_name_en' => 'Club', 'display_name_dv' => 'ކްލަބް', 'display_name_ar' => 'نادي'],
                ['name' => 'uniform_body', 'display_name_en' => 'Uniform Body', 'display_name_dv' => 'ޔުނީފޯމް ބޮޑީ', 'display_name_ar' => 'هيئة موحدة'],
            ]);
        }

        if (ContentStatus::first() === null) {
            DB::table('content_statuses')->insert([
                ['name' => 'draft', 'display_name_en' => 'Draft', 'display_name_dv' => 'ޑްރާފްޓް', 'display_name_ar' => 'مسودة'],
                ['name' => 'published', 'display_name_en' => 'Published', 'display_name_dv' => 'ޕަބްލިޝް', 'display_name_ar' => 'منشور'],
                ['name' => 'archived', 'display_name_en' => 'Archived', 'display_name_dv' => 'އާކައިވް', 'display_name_ar' => 'مؤرشف'],
                ['name' => 'scheduled', 'display_name_en' => 'Scheduled', 'display_name_dv' => 'ޝެޑިއުލް', 'display_name_ar' => 'مجدول'],
            ]);
        }

        if (AnnouncementPriority::first() === null) {
            DB::table('announcement_priorities')->insert([
                ['name' => 'low', 'display_name_en' => 'Low', 'display_name_dv' => 'ދަށް', 'display_name_ar' => 'منخفض'],
                ['name' => 'medium', 'display_name_en' => 'Medium', 'display_name_dv' => 'މެދުމިން', 'display_name_ar' => 'متوسط'],
                ['name' => 'high', 'display_name_en' => 'High', 'display_name_dv' => 'މަތި', 'display_name_ar' => 'عالي'],
                ['name' => 'urgent', 'display_name_en' => 'Urgent', 'display_name_dv' => 'ތުރާ', 'display_name_ar' => 'عاجل'],
                ['name' => 'critical', 'display_name_en' => 'Critical', 'display_name_dv' => 'ނާޒުކު', 'display_name_ar' => 'حرج'],
            ]);
        }

        if (AnnouncementType::first() === null) {
            DB::table('announcement_types')->insert([
                ['name' => 'general', 'display_name_en' => 'General', 'display_name_dv' => 'ޢާންމު', 'display_name_ar' => 'عام'],
                ['name' => 'academic', 'display_name_en' => 'Academic', 'display_name_dv' => 'ތަޢުލީމީ', 'display_name_ar' => 'أكاديمي'],
                ['name' => 'administrative', 'display_name_en' => 'Administrative', 'display_name_dv' => 'އިދާރީ', 'display_name_ar' => 'إداري'],
                ['name' => 'emergency', 'display_name_en' => 'Emergency', 'display_name_dv' => ' ತುರ್ತು', 'display_name_ar' => 'طوارئ'],
                ['name' => 'event', 'display_name_en' => 'Event', 'display_name_dv' => 'އިވެންޓް', 'display_name_ar' => 'حدث'],
            ]);
        }

        if (AudienceType::first() === null) {
            DB::table('audience_types')->insert([
                ['name' => 'all', 'display_name_en' => 'All', 'display_name_dv' => 'ހުރިހާ', 'display_name_ar' => 'الكل'],
                ['name' => 'students', 'display_name_en' => 'Students', 'display_name_dv' => 'ދަރިވަރުން', 'display_name_ar' => 'طلاب'],
                ['name' => 'parents', 'display_name_en' => 'Parents', 'display_name_dv' => 'ወላጆች', 'display_name_ar' => 'آباء'],
                ['name' => 'staff', 'display_name_en' => 'Staff', 'display_name_dv' => 'ሰራተኞች', 'display_name_ar' => 'موظفين'],
                ['name' => 'teachers', 'display_name_en' => 'Teachers', 'display_name_dv' => 'ޓީޗަރުން', 'display_name_ar' => 'معلمون'],
            ]);
        }

        if (DownloadCategory::first() === null) {
            DB::table('download_categories')->insert([
                ['name' => 'hr', 'display_name_en' => 'Human Resources', 'display_name_dv' => 'ހިއުމަން ރިސޯސަސް', 'display_name_ar' => 'الموارد البشرية'],
                ['name' => 'administration', 'display_name_en' => 'Administration', 'display_name_dv' => 'އިދާރީ', 'display_name_ar' => 'إدارة'],
                ['name' => 'academic', 'display_name_en' => 'Academic', 'display_name_dv' => 'ތަޢުލީމީ', 'display_name_ar' => 'أكاديمي'],
            ]);
        }

        if (DownloadFileType::first() === null) {
            DB::table('download_file_types')->insert([
                ['name' => 'pdf', 'display_name_en' => 'PDF', 'display_name_dv' => 'ޕީޑީއެފް', 'display_name_ar' => 'بي دي إف', 'mime_type' => 'application/pdf'],
                ['name' => 'doc', 'display_name_en' => 'Word Document', 'display_name_dv' => 'ވර්ޑް ޑޮކިއުމަންޓް', 'display_name_ar' => 'مستند وورد', 'mime_type' => 'application/msword'],
                ['name' => 'docx', 'display_name_en' => 'Word Document', 'display_name_dv' => 'ވර්ޑް ޑޮކިއުމަންޓް', 'display_name_ar' => 'مستند وورد', 'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                ['name' => 'xls', 'display_name_en' => 'Excel Spreadsheet', 'display_name_dv' => 'އެކްސެލް ޝީޓް', 'display_name_ar' => 'جدول بيانات إكسل', 'mime_type' => 'application/vnd.ms-excel'],
                ['name' => 'xlsx', 'display_name_en' => 'Excel Spreadsheet', 'display_name_dv' => 'އެކްސެލް ޝީޓް', 'display_name_ar' => 'جدول بيانات إكسل', 'mime_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
                ['name' => 'ppt', 'display_name_en' => 'PowerPoint Presentation', 'display_name_dv' => 'ޕަވަރޕޮއިންޓް ޕްރެސެންޓޭޝަން', 'display_name_ar' => 'عرض تقديمي باوربوينت', 'mime_type' => 'application/vnd.ms-powerpoint'],
                ['name' => 'pptx', 'display_name_en' => 'PowerPoint Presentation', 'display_name_dv' => 'ޕަވަރޕޮއިންޓް ޕްރެސެންޓޭޝަން', 'display_name_ar' => 'عرض تقديمي باوربوينت', 'mime_type' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            ]);
        }

        if (EventStatus::first() === null) {
            DB::table('event_statuses')->insert([
                ['name' => 'upcoming', 'display_name_en' => 'Upcoming', 'display_name_dv' => 'އަންނަ', 'display_name_ar' => 'قادم'],
                ['name' => 'ongoing', 'display_name_en' => 'Ongoing', 'display_name_dv' => 'جاري', 'display_name_ar' => 'جاري التنفيذ'],
                ['name' => 'completed', 'display_name_en' => 'Completed', 'display_name_dv' => 'ተጠናቋል', 'display_name_ar' => 'مكتمل'],
            ]);
        }

        if (GalleryCategory::first() === null) {
            DB::table('gallery_categories')->insert([
                ['name' => 'events', 'display_name_en' => 'Events', 'display_name_dv' => 'އިވެންޓްތައް', 'display_name_ar' => 'أحداث'],
                ['name' => 'activities', 'display_name_en' => 'Activities', 'display_name_dv' => 'ޙަރަކާތްތައް', 'display_name_ar' => 'أنشطة'],
                ['name' => 'achievements', 'display_name_en' => 'Achievements', 'display_name_dv' => 'ކާމިޔާބީތައް', 'display_name_ar' => 'إنجازات'],
                ['name' => 'facilities', 'display_name_en' => 'Facilities', 'display_name_dv' => 'ފެސިލިޓީތައް', 'display_name_ar' => 'مرافق'],
                ['name' => 'graduation', 'display_name_en' => 'Graduation', 'display_name_dv' => ' பட்டமளிப்பு', 'display_name_ar' => 'تخرج'],
            ]);
        }

        if (NewsCategory::first() === null) {
            DB::table('news_categories')->insert([
                ['name' => 'general', 'display_name_en' => 'General', 'display_name_dv' => 'ޢާންމު', 'display_name_ar' => 'عام'],
                ['name' => 'academic', 'display_name_en' => 'Academic', 'display_name_dv' => 'ތަޢުލީމީ', 'display_name_ar' => 'أكاديمي'],
                ['name' => 'events', 'display_name_en' => 'Events', 'display_name_dv' => 'އިވެންޓްތައް', 'display_name_ar' => 'أحداث'],
                ['name' => 'achievements', 'display_name_en' => 'Achievements', 'display_name_dv' => 'ކާމިޔާބީތައް', 'display_name_ar' => 'إنجازات'],
                ['name' => 'announcements', 'display_name_en' => 'Announcements', 'display_name_dv' => 'އިޢުލާންތައް', 'display_name_ar' => 'إعلانات'],
            ]);
        }

        if (PageContentType::first() === null) {
            DB::table('page_content_types')->insert([
                ['name' => 'institutional', 'display_name_en' => 'Institutional', 'display_name_dv' => 'އިންސްޓިޓިއުޝަނަލް', 'display_name_ar' => 'مؤسسي'],
                ['name' => 'general', 'display_name_en' => 'General', 'display_name_dv' => 'ޢާންމު', 'display_name_ar' => 'عام'],
                ['name' => 'history', 'display_name_en' => 'History', 'display_name_dv' => 'ތާރީޚް', 'display_name_ar' => 'تاريخ'],
                ['name' => 'governance', 'display_name_en' => 'Governance', 'display_name_dv' => 'ވެރިކަން', 'display_name_ar' => 'حوكمة'],
                ['name' => 'academics', 'display_name_en' => 'Academics', 'display_name_dv' => 'ތަޢުލީމީ', 'display_name_ar' => 'أكاديميون'],
                ['name' => 'policies', 'display_name_en' => 'Policies', 'display_name_dv' => 'គោលនบาย', 'display_name_ar' => 'سياسات'],
                ['name' => 'contact', 'display_name_en' => 'Contact', 'display_name_dv' => 'ގުޅရန်', 'display_name_ar' => 'اتصل'],
            ]);
        }

        if (ActivityPostType::first() === null) {
            DB::table('activity_post_types')->insert([
                ['name' => 'announcement', 'display_name_en' => 'Announcement', 'display_name_dv' => 'އިޢުލާން', 'display_name_ar' => 'إعلان'],
                ['name' => 'event', 'display_name_en' => 'Event', 'display_name_dv' => 'އިވެންޓް', 'display_name_ar' => 'حدث'],
                ['name' => 'update', 'display_name_en' => 'Update', 'display_name_dv' => 'އަޕްޑޭޓް', 'display_name_ar' => 'تحديث'],
                ['name' => 'achievement', 'display_name_en' => 'Achievement', 'display_name_dv' => 'ކާމިޔާބީ', 'display_name_ar' => 'إنجاز'],
            ]);
        }
    }
}