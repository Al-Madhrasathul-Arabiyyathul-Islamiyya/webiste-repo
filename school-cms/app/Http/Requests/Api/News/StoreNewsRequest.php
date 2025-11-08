<?php

namespace App\Http\Requests\Api\News;

use App\Http\Requests\Api\ApiFormRequest;
use App\Models\News;
use Illuminate\Contracts\Validation\Validator;


class StoreNewsRequest extends ApiFormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', News::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Core required fields
            'slug' => 'required|string|max:255|unique:news,slug|regex:/^[a-z0-9-]+$/',
            'news_category_id' => 'required|integer|exists:news_categories,id',
            
            // Multilingual content
            'titles' => 'required|array',
            'titles.dv' => 'required|string|max:255',
            'titles.ar' => 'nullable|string|max:255',
            'titles.en' => 'nullable|string|max:255',
            'contents' => 'required|array',
            'contents.dv' => 'required',
            'contents.ar' => 'nullable',
            'contents.en' => 'nullable',
            
            // Excerpt required in same languages as content
            'short_description' => 'required|array',
            'short_description.dv' => 'required|string',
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
            'slug.required' => 'News slug is required.',
            'slug.unique' => 'This slug is already taken.',
            'slug.regex' => 'Slug must only contain lowercase letters, numbers, and hyphens.',
            'news_category_id.required' => 'News category is required.',
            'news_category_id.exists' => 'Selected news category does not exist.',
            'titles.required' => 'News titles are required.',
            'titles.array' => 'News titles must be provided as a multilingual object.',
            'titles.dv.required' => 'Dhivehi title is required.',
            'contents.required' => 'News contents are required.',
            'contents.array' => 'News contents must be provided as a multilingual object.',
            'contents.dv.required' => 'Dhivehi content is required.',
            'short_description.required' => 'News excerpt is required.',
            'short_description.dv.required' => 'Dhivehi excerpt is required.',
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
