<?php

namespace Tests\Feature;

use App\Models\Test;
use App\Models\Tree;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TestAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function createOwnerAndTree(): array
    {
        $user = User::query()->create([
            'name' => 'Availability User',
            'login' => 'availability_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);
        Sanctum::actingAs($user);

        $tree = Tree::query()->create([
            'name' => 'Availability Folder',
            'slug' => 'availability-' . uniqid(),
            'tree_id' => null,
            'user_id' => $user->id,
            'type' => 'folder',
            'position' => 0,
        ]);

        return [$user, $tree];
    }

    private function createTest(Tree $tree, array $settings = []): Test
    {
        return Test::query()->create([
            'title' => 'Availability Test',
            'description' => 'Test description',
            'timeLimit' => 30,
            'tree_id' => $tree->id,
            'settings' => array_merge([
                'shuffleQuestions' => false,
                'shuffleAnswers' => false,
                'showCorrectAnswersAfterFinish' => false,
                'allowRetake' => true,
                'allowQuestionNavigation' => true,
                'randomQuestionCount' => 0,
            ], $settings),
            'grading' => [],
        ]);
    }

    public function test_server_settings_endpoint_returns_server_timezone(): void
    {
        $this->createOwnerAndTree();

        $response = $this->getJson('/api/server-settings');

        $response->assertOk();
        $response->assertJsonStructure(['timezone', 'now']);
        $this->assertNotEmpty($response->json('timezone'));
    }

    public function test_store_normalizes_availability_settings_and_validates_range(): void
    {
        [$user, $tree] = $this->createOwnerAndTree();
        config(['app.timezone' => 'Asia/Vladivostok']);

        $response = $this->postJson('/api/tests', [
            'title' => 'Window Test',
            'description' => 'Description',
            'timeLimit' => 30,
            'tree_id' => $tree->id,
            'settings' => [
                'isAvailable' => true,
                'availableFrom' => '2026-12-18T10:00',
                'availableTo' => '2026-12-18T12:30',
            ],
            'questions' => [],
        ]);

        $response->assertCreated();
        $test = Test::query()->where('tree_id', $tree->id)->firstOrFail();
        $this->assertTrue($test->settings['isAvailable']);
        $this->assertSame('2026-12-18T10:00', $test->settings['availableFrom']);
        $this->assertSame('2026-12-18T12:30', $test->settings['availableTo']);

        $invalid = $this->postJson('/api/tests', [
            'title' => 'Invalid Window Test',
            'description' => 'Description',
            'timeLimit' => 30,
            'tree_id' => $tree->id,
            'settings' => [
                'isAvailable' => true,
                'availableFrom' => '2026-12-18T12:30',
                'availableTo' => '2026-12-18T10:00',
            ],
            'questions' => [],
        ]);

        $invalid->assertStatus(422);
        $invalid->assertJsonValidationErrors('settings.availableTo');

        $equal = $this->postJson('/api/tests', [
            'title' => 'Equal Window Test',
            'description' => 'Description',
            'timeLimit' => 30,
            'tree_id' => $tree->id,
            'settings' => [
                'isAvailable' => true,
                'availableFrom' => '2026-12-18T10:00',
                'availableTo' => '2026-12-18T10:00',
            ],
            'questions' => [],
        ]);

        $equal->assertStatus(422);
        $equal->assertJsonValidationErrors('settings.availableTo');
    }

    public function test_test_tree_returns_availability_metadata(): void
    {
        [, $tree] = $this->createOwnerAndTree();
        $this->createTest($tree, [
            'isAvailable' => false,
            'availableFrom' => '2026-12-18T10:00',
            'availableTo' => '2026-12-18T12:00',
        ]);

        $response = $this->getJson("/api/tests/{$tree->id}/get");

        $response->assertOk();
        $test = $response->json('data.0');
        $this->assertArrayHasKey('server_timezone', $test);
        $this->assertArrayHasKey('server_now', $test);
        $this->assertFalse($test['available_now']);
        $this->assertSame('Прохождение теста отключено.', $test['availability_message']);
    }

    public function test_attempt_is_blocked_when_test_is_disabled(): void
    {
        [, $tree] = $this->createOwnerAndTree();
        $test = $this->createTest($tree, ['isAvailable' => false]);

        $response = $this->postJson("/api/tests/{$test->id}/attempts", [
            'user_name' => 'Student',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.test_id.0', 'Прохождение теста отключено.');
        $this->assertDatabaseCount('test_attempts', 0);
    }

    public function test_attempt_respects_server_time_window(): void
    {
        [, $tree] = $this->createOwnerAndTree();
        $timezone = (string) config('app.timezone', 'UTC');
        $now = now($timezone);

        $futureTest = $this->createTest($tree, [
            'availableFrom' => $now->copy()->addHour()->format('Y-m-d\TH:i'),
            'availableTo' => $now->copy()->addHours(2)->format('Y-m-d\TH:i'),
        ]);

        $blocked = $this->postJson("/api/tests/{$futureTest->id}/attempts", [
            'user_name' => 'Student',
        ]);
        $blocked->assertStatus(422);
        $this->assertStringContainsString('Тест будет доступен с', $blocked->json('errors.test_id.0'));

        $activeTest = $this->createTest($tree, [
            'availableFrom' => $now->copy()->subHour()->format('Y-m-d\TH:i'),
            'availableTo' => $now->copy()->addHour()->format('Y-m-d\TH:i'),
        ]);

        $allowed = $this->postJson("/api/tests/{$activeTest->id}/attempts", [
            'user_name' => 'Student',
        ]);
        $allowed->assertCreated();
        $allowed->assertJsonStructure(['data' => ['attempt_id', 'test']]);
    }

    public function test_attempt_is_blocked_after_window_ends(): void
    {
        [, $tree] = $this->createOwnerAndTree();
        $timezone = (string) config('app.timezone', 'UTC');
        $now = now($timezone);

        $expiredTest = $this->createTest($tree, [
            'availableFrom' => $now->copy()->subHours(2)->format('Y-m-d\TH:i'),
            'availableTo' => $now->copy()->subHour()->format('Y-m-d\TH:i'),
        ]);

        $response = $this->postJson("/api/tests/{$expiredTest->id}/attempts", [
            'user_name' => 'Student',
        ]);

        $response->assertStatus(422);
        $this->assertStringContainsString('Срок прохождения теста истёк', $response->json('errors.test_id.0'));
    }

    public function test_direct_result_submission_is_blocked_when_test_is_unavailable(): void
    {
        [, $tree] = $this->createOwnerAndTree();
        $test = $this->createTest($tree, ['isAvailable' => false]);

        $response = $this->postJson('/api/results', [
            'test_id' => $test->id,
            'user_name' => 'Student',
            'time_spent' => 10,
            'user_answers' => ['0' => 'answer'],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('errors.test_id.0', 'Прохождение теста отключено.');
    }
}
