<?php

namespace Database\Factories\Lookups;

use App\Models\Lookups\ContentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class ContentStatusFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = ContentStatus::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $statuses = [
            ['name' => 'published', 'en' => 'Published', 'dv' => 'ޝާއިޢު', 'ar' => 'منشور'],
            ['name' => 'draft', 'en' => 'Draft', 'dv' => 'ޑްރާފްޓް', 'ar' => 'مسودة'], 
            ['name' => 'archived', 'en' => 'Archived', 'dv' => 'އާކައިވް', 'ar' => 'مؤرشف'],
        ];
        
        $status = $this->faker->randomElement($statuses);
        
        return [
            'name' => $status['name'],
            'display_name_en' => $status['en'],
            'display_name_dv' => $status['dv'],
            'display_name_ar' => $status['ar'],
        ];
    }
    
    public function published()
    {
        return $this->state([
            'name' => 'published',
            'display_name_en' => 'Published',
            'display_name_dv' => 'ޝާއިޢު',
            'display_name_ar' => 'منشور',
        ]);
    }
    
    public function draft()
    {
        return $this->state([
            'name' => 'draft',
            'display_name_en' => 'Draft',
            'display_name_dv' => 'ޑްރާފްޓް',
            'display_name_ar' => 'مسودة',
        ]);
    }
    
    public function archived()
    {
        return $this->state([
            'name' => 'archived',
            'display_name_en' => 'Archived',
            'display_name_dv' => 'އާކައިވް',
            'display_name_ar' => 'مؤرشف',
        ]);
    }
}
