<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponses;
use Illuminate\Http\Request;

class BaseController extends Controller
{
    use ApiResponses;

    

    protected function getLanguageFromRequest(Request $request)
    {
        $language = $request->get('language', app()->getLocale());
        
        // Validate language is supported
        if (!in_array($language, ['dv', 'ar', 'en'])) {
            $language = 'dv'; // Default to Dhivehi
        }

        app()->setLocale($language);
        
        return $language;
    }

    protected function parseIncludeParameter(Request $request)
    {
        $include = $request->get('include', '');
        
        if (empty($include)) {
            return [];
        }

        return array_filter(explode(',', $include));
    }

    protected function parseSortParameter(Request $request, $defaultSort = 'created_at', $defaultOrder = 'desc')
    {
        return [
            'sort' => $request->get('sort', $defaultSort),
            'order' => $request->get('order', $defaultOrder) === 'asc' ? 'asc' : 'desc'
        ];
    }
}