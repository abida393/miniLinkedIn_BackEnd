<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Post;
use App\Models\Like;
use App\Models\Comment;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /**
     * Get the latest posts with user, comments, and like data.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Post::with(['author.profile', 'comments.author', 'likes', 'originalPost'])
            ->withCount(['comments', 'likes']);

        // Filtering by user
        if ($request->has('user_id')) {
            $query->where('author_id', $request->user_id);
        } else {
            // Hide reposts from the main feed
            $query->whereNull('original_post_id');
        }

        // Filtering by type
        if ($request->has('type') && $request->type !== 'ALL') {
            $query->where('type', $request->type);
        }

        // Search in content
        if ($request->has('q')) {
            $q = $request->q;
            $query->where(function($q2) use ($q) {
                $q2->where('content', 'like', "%$q%")
                   ->orWhere('article_title', 'like', "%$q%");
            });
        }

        // Sorting
        if ($request->sort === 'popular') {
            $query->orderBy('likes_count', 'desc');
        } else {
            $query->latest();
        }

        $posts = $query->get();
        $posts->each(function ($post) {
            $post->is_liked = $post->isLikedBy(auth()->user());
        });

        return response()->json($posts);
    }

    public function share(Request $request, Post $post): JsonResponse
    {
        $validated = $request->validate([
            'share_comment' => 'nullable|string',
        ]);

        $repost = Post::create([
            'author_id' => auth()->id(),
            'content' => $validated['share_comment'] ?? '', // Comment added by the sharer
            'original_post_id' => $post->id,
            'type' => $post->type, // Keep same type for filtering
        ]);

        return response()->json($repost->load(['author.profile', 'originalPost.author.profile', 'comments.author', 'likes']));
    }



    /**
     * Store a new post.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'content'       => 'nullable|string',
            'type'          => 'required|in:UNIVERSITY_PROJECT,SCIENTIFIC_ARTICLE,GENERAL',
            'file'          => 'nullable|file|max:10240',
            'link_url'      => 'nullable|url',
            'article_title' => 'nullable|string|max:255',
            'journal'       => 'nullable|string|max:255',
            'doi'           => 'nullable|string|max:255',
            'keywords'      => 'nullable|string|max:500',
            'abstract'      => 'nullable|string',
        ]);

        // Seuls Enseignants et Chercheurs peuvent publier des articles scientifiques
        if ($validated['type'] === 'SCIENTIFIC_ARTICLE' && !in_array($request->user()->role, ['TEACHER', 'RESEARCHER'])) {
            return response()->json([
                'message' => 'Seuls les enseignants et chercheurs peuvent publier des articles scientifiques.'
            ], 403);
        }

        if (empty($validated['content']) && !$request->hasFile('file')) {
            return response()->json(['message' => 'Contenu ou fichier requis.'], 422);
        }

        $fileUrl = null;
        if ($request->hasFile('file')) {
            $fileUrl = $request->file('file')->store('posts', 'public');
        }

        $post = $request->user()->posts()->create([
            'content'       => $validated['content'] ?? '',
            'type'          => $validated['type'],
            'file_url'      => $fileUrl,
            'link_url'      => $validated['link_url'] ?? null,
            'article_title' => $validated['article_title'] ?? null,
            'journal'       => $validated['journal'] ?? null,
            'doi'           => $validated['doi'] ?? null,
            'keywords'      => $validated['keywords'] ?? null,
            'abstract'      => $validated['abstract'] ?? null,
        ]);

        return response()->json($post->load('author.profile'), 201);
    }

    /**
     * Toggle like/unlike on a post.
     */
    public function toggleLike(Post $post): JsonResponse
    {
        $userId = auth()->id();
        $like = $post->likes()->where('user_id', $userId)->first();

        if ($like) {
            $like->delete();
            $status = 'unliked';
        } else {
            $post->likes()->create(['user_id' => $userId]);
            $status = 'liked';

            // Notify author
            if ($post->author_id !== $userId) {
                $post->author->notifications()->create([
                    'type' => 'POST_LIKED',
                    'message' => auth()->user()->first_name . ' a aimé votre publication.',
                    'reference_id' => $post->id,
                    'reference_type' => 'POST',
                ]);
            }
        }

        return response()->json([
            'status' => $status,
            'likes_count' => $post->likes()->count()
        ]);
    }

    /**
     * Store a new comment on a post.
     */
    public function comment(Request $request, Post $post): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'required|string|max:1000',
        ]);

        $comment = $post->comments()->create([
            'author_id' => $request->user()->id,
            'content' => $validated['content'],
        ]);

        // Notify author
        if ($post->author_id !== auth()->id()) {
            $post->author->notifications()->create([
                'type' => 'POST_COMMENTED',
                'message' => auth()->user()->first_name . ' a commenté votre publication.',
                'reference_id' => $post->id,
                'reference_type' => 'POST',
            ]);
        }

        return response()->json($comment->load('author.profile'), 201);
    }

    /**
     * Remove a post.
     */
    public function destroy(Post $post): JsonResponse
    {
        if ($post->author_id !== auth()->id() && auth()->user()->role !== 'ADMIN') {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        if ($post->file_url) {
            Storage::disk('public')->delete($post->file_url);
        }

        $post->delete();

        return response()->json(['message' => 'Post supprimé avec succès.']);
    }
}
