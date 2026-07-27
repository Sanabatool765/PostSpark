<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SavedPost;
use Illuminate\Http\Request;

class SavedPostController extends Controller
{
    /**
     * GET /api/saved-posts
     */
    public function index(Request $request)
    {
        $posts = SavedPost::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json($posts);
    }
}
