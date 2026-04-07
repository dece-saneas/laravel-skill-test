<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    // -----------------------------------------------
    // 4-1. posts.index
    // -----------------------------------------------

    public function test_index_returns_only_published_posts(): void
    {
        $user = User::factory()->create();

        // Published
        $published = Post::factory()->create([
            'user_id' => $user->id,
            'is_draft' => false,
            'published_at' => now()->subDay(),
        ]);

        // Draft
        Post::factory()->create([
            'user_id' => $user->id,
            'is_draft' => true,
            'published_at' => null,
        ]);

        // Scheduled
        Post::factory()->create([
            'user_id' => $user->id,
            'is_draft' => false,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->getJson(route('posts.index'));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $published->id);
    }

    public function test_index_includes_user_data(): void
    {
        $user = User::factory()->create();
        Post::factory()->create([
            'user_id' => $user->id,
            'is_draft' => false,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->getJson(route('posts.index'));

        $response->assertOk()
            ->assertJsonStructure(['data' => [['id', 'title', 'content', 'user']]]);
    }

    public function test_index_paginates_at_20(): void
    {
        $user = User::factory()->create();
        Post::factory()->count(25)->create([
            'user_id' => $user->id,
            'is_draft' => false,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->getJson(route('posts.index'));

        $response->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('per_page', 20);
    }

    // -----------------------------------------------
    // 4-2. posts.create
    // -----------------------------------------------

    public function test_create_requires_authentication(): void
    {
        $response = $this->get(route('posts.create'));

        $response->assertRedirect(route('login'));
    }

    public function test_create_returns_form_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson(route('posts.create'));

        $response->assertOk()
            ->assertJsonPath('form', 'posts.create');
    }

    // -----------------------------------------------
    // 4-3. posts.store
    // -----------------------------------------------

    public function test_store_requires_authentication(): void
    {
        $response = $this->postJson(route('posts.store'), [
            'title' => 'Test',
            'content' => 'Content',
        ]);

        $response->assertUnauthorized();
    }

    public function test_store_creates_post_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('posts.store'), [
            'title' => 'New Post',
            'content' => 'Post content',
        ]);

        $response->assertCreated()
            ->assertJsonPath('title', 'New Post');

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'title' => 'New Post',
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('posts.store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'content']);
    }

    // -----------------------------------------------
    // 4-4. posts.show
    // -----------------------------------------------

    public function test_show_returns_active_post(): void
    {
        $post = Post::factory()->create([
            'user_id' => User::factory(),
            'is_draft' => false,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->getJson(route('posts.show', $post));

        $response->assertOk()
            ->assertJsonPath('id', $post->id)
            ->assertJsonStructure(['id', 'title', 'content', 'user']);
    }

    public function test_show_returns_404_for_draft(): void
    {
        $post = Post::factory()->create([
            'user_id' => User::factory(),
            'is_draft' => true,
            'published_at' => null,
        ]);

        $response = $this->getJson(route('posts.show', $post));

        $response->assertNotFound();
    }

    public function test_show_returns_404_for_scheduled(): void
    {
        $post = Post::factory()->create([
            'user_id' => User::factory(),
            'is_draft' => false,
            'published_at' => now()->addDay(),
        ]);

        $response = $this->getJson(route('posts.show', $post));

        $response->assertNotFound();
    }

    // -----------------------------------------------
    // 4-5. posts.edit
    // -----------------------------------------------

    public function test_edit_requires_authentication(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);

        $response = $this->get(route('posts.edit', $post));

        $response->assertRedirect(route('login'));
    }

    public function test_edit_returns_form_for_author(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson(route('posts.edit', $post));

        $response->assertOk()
            ->assertJsonPath('form', 'posts.edit');
    }

    public function test_edit_forbidden_for_non_author(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->get(route('posts.edit', $post));

        $response->assertForbidden();
    }

    // -----------------------------------------------
    // 4-6. posts.update
    // -----------------------------------------------

    public function test_update_requires_authentication(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);

        $response = $this->putJson(route('posts.update', $post), [
            'title' => 'Updated',
        ]);

        $response->assertUnauthorized();
    }

    public function test_update_allows_author(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->putJson(route('posts.update', $post), [
            'title' => 'Updated Title',
        ]);

        $response->assertOk()
            ->assertJsonPath('title', 'Updated Title');
    }

    public function test_update_forbidden_for_non_author(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->putJson(route('posts.update', $post), [
            'title' => 'Hacked',
        ]);

        $response->assertForbidden();
    }

    public function test_update_validates_data(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->putJson(route('posts.update', $post), [
            'title' => '',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    // -----------------------------------------------
    // 4-7. posts.destroy
    // -----------------------------------------------

    public function test_destroy_requires_authentication(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);

        $response = $this->deleteJson(route('posts.destroy', $post));

        $response->assertUnauthorized();
    }

    public function test_destroy_allows_author(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->deleteJson(route('posts.destroy', $post));

        $response->assertNoContent();
        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_destroy_forbidden_for_non_author(): void
    {
        $post = Post::factory()->create(['user_id' => User::factory()]);
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)->deleteJson(route('posts.destroy', $post));

        $response->assertForbidden();
    }
}
