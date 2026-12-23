<?php

namespace Tests\Feature;

use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TestFolderNameGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_cannot_create_duplicate_folder_with_own_name(): void
    {
        $manager = User::query()->create([
            'name' => 'Шабунина Н.С.',
            'login' => 'shabunina_' . uniqid(),
            'password' => 'password',
            'role' => 'ceo',
        ]);
        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/folder', [
            'name' => 'Шабунина Н. С.',
            'tree_id' => 'user_' . $manager->id,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Нельзя создавать внутри папки менеджера ещё одну папку с его именем. Добавляйте материалы сразу в существующую папку.',
        ]);
        $this->assertDatabaseCount('trees', 0);

        $allowed = $this->postJson('/api/folder', [
            'name' => 'Работы',
            'tree_id' => 'user_' . $manager->id,
        ]);

        $allowed->assertOk();
        $tree = Tree::query()->firstOrFail();
        $this->assertSame('Работы', $tree->name);
        $this->assertSame($manager->id, $tree->user_id);
        $this->assertNull($tree->tree_id);
    }
}
