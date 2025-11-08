<?php

namespace App\Http\Requests\Api\News;

use App\Http\Requests\Api\ApiFormRequest;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNewsRequest extends ApiFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $news = $this->route('news');
        return $this->user()->can('update', $news);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Core fields (optional for updates)
            'slug' => 'sometimes|string|max:255|unique:news,slug,' . $this->route('news') . '|regex:/^[a-z0-9-]+$/',
            'news_category_id' => 'sometimes|integer|exists:news_categories,id',
            
            // Multilingual content
            'titles' => 'sometimes|required|array',
            'titles.dv' => 'sometimes|required|string|max:255',
            'titles.ar' => 'nullable|string|max:255',
            'titles.en' => 'nullable|string|max:255',
            'contents' => 'sometimes|required|array',
            'contents.dv' => 'sometimes|required',
            'contents.ar' => 'nullable',
            'contents.en' => 'nullable',
            
            // Excerpt (optional for updates but must be array if provided)
            'short_description' => 'sometimes|array',
            'short_description.dv' => 'sometimes|string',
            'short_description.ar' => 'nullable|string',
            'short_description.en' => 'nullable|string',
            
            // Optional fields
            'status' => 'nullable|in:draft,published',
            'featured' => 'nullable|boolean',
            'auto_post_social' => 'nullable|boolean',
            'media' => 'nullable|array',
            'media.*' => 'integer|exists:media,id',
            'keywords' => 'nullable|array',
            'keywords.*' => 'string|max:100',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'titles.required' => 'News titles are required.',
            'titles.array' => 'News titles must be provided as a multilingual object.',
            'titles.dv.required' => 'Dhivehi title is required.',
            'contents.required' => 'News contents are required.',
            'contents.array' => 'News contents must be provided as a multilingual object.',
            'contents.dv.required' => 'Dhivehi content is required.',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'titles' => 'news titles',
            'contents' => 'news contents',
            'titles.dv' => 'Dhivehi title',
            'titles.ar' => 'Arabic title',
            'titles.en' => 'English title',
            'contents.dv' => 'Dhivehi content',
            'contents.ar' => 'Arabic content',
            'contents.en' => 'English content',
        ];
    }
}
