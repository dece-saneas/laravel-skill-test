<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DestroyPostRequest;
use App\Http\Requests\EditPostRequest;
use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\JsonResponse;

class PostController extends Controller
{
    public function index(): JsonResponse
    {
        $posts = Post::active()
            ->with('user')
            ->latest('published_at')
            ->paginate(20);

        return response()->json($posts);
    }

    public function create(): JsonResponse
    {
        return response()->json(['form' => 'posts.create']);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $request->user()->posts()->create($request->validated());

        return response()->json($post, 201);
    }

    public function show(Post $post): JsonResponse
    {
        abort_if(!$post->isPublished(), 404);

        $post->load('user');

        return response()->json($post);
    }

    public function edit(EditPostRequest $request, Post $post): JsonResponse
    {
        return response()->json(['form' => 'posts.edit', 'post' => $post]);
    }

    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $post->update($request->validated());

        return response()->json($post);
    }

    public function destroy(DestroyPostRequest $request, Post $post): JsonResponse
    {
        $post->delete();

        return response()->json(null, 204);
    }
}
