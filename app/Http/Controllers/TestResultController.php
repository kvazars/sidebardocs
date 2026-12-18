<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\TestResult;
use App\Models\Tree;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class TestResultController extends Controller
{
    // public function index(): JsonResponse
    // {
    //     $results = TestResult::with('test')->get();
    //     return response()->json(['data' => $results]);
    // }
    public function resultTree(Tree $tree_id): JsonResponse
    {
        $this->authorizeResultsAccess($tree_id->user_id);

        $test = Test::where("tree_id", $tree_id->id)->pluck('id')->toArray();
        if ($test) {
            $results = TestResult::with('test', 'user')->whereIn("test_id", $test)->get();
            return response()->json(['data' => $results]);
        }
        return response()->json(['data' => []]);
    }
    public function resultAll(): JsonResponse
    {
        $tree = Tree::where("user_id", Auth::id())->pluck("id")->toArray();

        $test = Test::whereIn("tree_id", $tree)->pluck('id')->toArray();

        $results = TestResult::with('test', 'user')->whereIn("test_id", $test)->orderBy("created_at", "desc")->get();
        return response()->json(['data' => $results]);
    }

    public function bulkDelete(Request $request)
    {
        TestResult::whereIn("id", $request->result_ids)->delete();
        return response()->json(['message' => 'Успешно удалены выбранные резульаты']);
    }




    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'test_id' => 'required|exists:tests,id',
            'user_name' => 'nullable|string|max:255',
            'time_spent' => 'required|integer',
            'user_answers' => 'required|array',
            'attempt_id' => 'nullable|integer|exists:test_attempts,id',
            'question_ids' => 'nullable|array',
            'question_ids.*' => 'integer',
        ]);

        $test = Test::with('questions')->findOrFail($validated['test_id']);
        $attempt = $this->resolveAttemptForSubmission($validated, $test);
        if (!$attempt && !$test->isAvailableNow()) {
            $availability = $test->availabilityState();
            throw ValidationException::withMessages([
                'test_id' => $availability['message'] ?: 'Тест сейчас недоступен для прохождения.',
            ]);
        }
        $userName = $attempt ? $attempt->user_name : ($validated['user_name'] ?? null);
        if (!$attempt && $this->requiresServerAttempt($test)) {
            throw ValidationException::withMessages([
                'attempt_id' => 'Для теста со случайной выборкой необходимо начать серверную попытку.',
            ]);
        }

        $this->ensureAttemptIsAllowed($test, $userName);

        $calculatedResult = $this->calculateResult(
            $test,
            $validated['user_answers'],
            $attempt ? $attempt->question_ids : ($validated['question_ids'] ?? null),
            !$attempt
        );

        $storedResult = TestResult::create([
            'user_id' => Auth::id(),
            'test_id' => $test->id,
            'test_attempt_id' => $attempt?->id,
            'user_name' => $userName,
            'total_score' => $calculatedResult['total_score'],
            'max_score' => $calculatedResult['max_score'],
            'percentage' => $calculatedResult['percentage'],
            'grade' => $calculatedResult['grade'],
            'time_spent' => max(0, (int) $validated['time_spent']),
            'question_results' => $calculatedResult['question_results'],
        ]);

        if ($attempt) {
            $attempt->update(['completed_at' => now()]);
        }

        return response()->json([
            'message' => 'Спасибо за прохождение теста!',
            'data' => $this->buildStudentResultResponse($storedResult, $test),
        ]);
    }

    private function resolveAttemptForSubmission(array $validated, Test $test): ?TestAttempt
    {
        if (empty($validated['attempt_id'])) {
            return null;
        }

        $attempt = TestAttempt::findOrFail((int) $validated['attempt_id']);

        if ((int) $attempt->test_id !== (int) $test->id) {
            throw ValidationException::withMessages([
                'attempt_id' => 'Попытка не относится к переданному тесту.',
            ]);
        }

        if ((int) $attempt->user_id !== (int) Auth::id()) {
            abort(403, 'Недостаточно прав для завершения этой попытки.');
        }

        if ($attempt->completed_at !== null) {
            throw ValidationException::withMessages([
                'attempt_id' => 'Эта попытка уже завершена.',
            ]);
        }

        return $attempt;
    }

    public function show(TestResult $result): JsonResponse
    {
        return response()->json(['data' => $result->load('test')]);
    }

    public function destroy(TestResult $result): JsonResponse
    {
        $result->delete();
        return response()->json(['message' => 'Результат успешно удалён']);
    }

    public function clear()
    {
        // TestResult::delete();
        return response()->json(['message' => 'All results cleared successfully']);
    }

    public function testResults($testId): JsonResponse
    {
        $test = Test::findOrFail($testId);
        $treeOwnerId = Tree::where('id', $test->tree_id)->value('user_id');

        $this->authorizeResultsAccess($treeOwnerId);

        $results = TestResult::where('test_id', $testId)->with('test')->get();
        return response()->json(['data' => $results]);
    }

    private function authorizeResultsAccess(?int $ownerId): void
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        if ((int) $user->id === (int) $ownerId || in_array($user->role, ['admin', 'ceo'], true)) {
            return;
        }

        abort(403, 'Недостаточно прав для просмотра результатов теста.');
    }

    private function calculateResult(
        Test $test,
        array $submittedAnswers,
        ?array $questionIds = null,
        bool $enforceExpectedQuestionCount = true
    ): array
    {
        $questions = $this->resolveQuestionsForAttempt($test, $questionIds, $enforceExpectedQuestionCount);
        $questionResults = [];
        $totalScore = 0;
        $maxScore = 0;

        foreach ($questions as $originalIndex => $question) {
            $options = $question->options ?? [];
            $maxPoints = (float) $question->points;
            $maxScore += $maxPoints;

            $userAnswer = $submittedAnswers[(string) $originalIndex] ?? $submittedAnswers[$originalIndex] ?? null;
            $evaluation = $this->evaluateQuestion($question->type, $options, $userAnswer, $maxPoints);
            $totalScore += $evaluation['score'];

            $questionResults[] = [
                'question' => $question->text,
                'userAnswer' => $this->formatUserAnswerForDisplay($question->type, $options, $userAnswer),
                'correct_answer' => $this->getCorrectAnswer($question->type, $options),
                'isCorrect' => $evaluation['isCorrect'],
                'score' => $evaluation['score'],
                'max_score' => $maxPoints,
                'originalIndex' => $originalIndex,
                'answered' => $evaluation['answered'],
                'question_id' => $question->id,
                'question_stable_key' => $question->stable_key,
            ];
        }

        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100) : 0;

        return [
            'total_score' => $totalScore,
            'max_score' => $maxScore,
            'percentage' => $percentage,
            'grade' => $this->calculateGrade($test, $percentage),
            'question_results' => $questionResults,
        ];
    }

    private function resolveQuestionsForAttempt(
        Test $test,
        ?array $questionIds = null,
        bool $enforceExpectedQuestionCount = true
    )
    {
        $questions = $test->questions->values();
        $expectedQuestionCount = $this->expectedQuestionCountForAttempt($test, $questions->count());

        if (!$questionIds || count($questionIds) === 0) {
            if ($enforceExpectedQuestionCount && $expectedQuestionCount !== $questions->count()) {
                throw ValidationException::withMessages([
                    'question_ids' => sprintf(
                        'Для этого теста необходимо передать ровно %d вопросов для проверки результата.',
                        $expectedQuestionCount
                    ),
                ]);
            }

            return $questions;
        }

        $uniqueIds = array_values(array_unique(array_map('intval', $questionIds)));
        if (count($uniqueIds) !== count($questionIds)) {
            throw ValidationException::withMessages([
                'question_ids' => 'Передан повторяющийся набор вопросов для проверки результата.',
            ]);
        }

        if ($enforceExpectedQuestionCount && count($uniqueIds) !== $expectedQuestionCount) {
            throw ValidationException::withMessages([
                'question_ids' => sprintf(
                    'Для этого теста необходимо передать ровно %d вопросов для проверки результата.',
                    $expectedQuestionCount
                ),
            ]);
        }

        $questionMap = $questions->keyBy('id');
        $resolvedQuestions = collect($uniqueIds)
            ->map(fn($id) => $questionMap->get($id))
            ->filter()
            ->values();

        if ($resolvedQuestions->count() !== count($uniqueIds)) {
            throw ValidationException::withMessages([
                'question_ids' => 'Передан некорректный набор вопросов для проверки результата.',
            ]);
        }

        return $resolvedQuestions;
    }

    private function expectedQuestionCountForAttempt(Test $test, int $bankCount): int
    {
        $randomQuestionCount = (int) data_get($test->settings, 'randomQuestionCount', 0);

        if ($randomQuestionCount > 0 && $randomQuestionCount < $bankCount) {
            return $randomQuestionCount;
        }

        return $bankCount;
    }

    private function requiresServerAttempt(Test $test): bool
    {
        $bankCount = $test->questions->count();
        $randomQuestionCount = (int) data_get($test->settings, 'randomQuestionCount', 0);

        return $randomQuestionCount > 0 && $randomQuestionCount < $bankCount;
    }

    private function ensureAttemptIsAllowed(Test $test, ?string $userName): void
    {
        if ((bool) data_get($test->settings, 'allowRetake', true)) {
            return;
        }

        $query = TestResult::where('test_id', $test->id);
        $normalizedUserName = mb_strtolower(trim((string) $userName));
        $authId = Auth::id();

        $query->where(function ($attemptQuery) use ($authId, $normalizedUserName) {
            if ($authId) {
                $attemptQuery->where('user_id', $authId);
            }

            if ($normalizedUserName !== '') {
                $method = $authId ? 'orWhereRaw' : 'whereRaw';
                $attemptQuery->{$method}('LOWER(TRIM(user_name)) = ?', [$normalizedUserName]);
            }
        });

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'test_id' => 'Повторное прохождение этого теста запрещено.',
            ]);
        }
    }

    private function evaluateQuestion(string $type, mixed $options, mixed $userAnswer, float $maxPoints): array
    {
        $answered = false;
        $isCorrect = false;

        switch ($type) {
            case 'single':
                $options = is_array($options) ? $options : [];
                $answered = $userAnswer !== null && $userAnswer !== '' && is_numeric($userAnswer);
                if ($answered) {
                    $selectedIndex = (int) $userAnswer;
                    $correctIndex = collect($options)->search(fn($option) => ($option['correct'] ?? false) === true);
                    $isCorrect = $correctIndex !== false && $selectedIndex === $correctIndex;
                }
                break;

            case 'truefalse':
                $answered = $userAnswer !== null && $userAnswer !== '';
                if ($answered) {
                    $correctValue = $this->getTrueFalseCorrectValue($options);
                    $isCorrect = (string) $userAnswer === $correctValue;
                }
                break;

            case 'multiple':
                $options = is_array($options) ? $options : [];
                $selectedValues = is_array($userAnswer) ? array_values(array_map('intval', $userAnswer)) : [];
                $answered = count($selectedValues) > 0;
                $correctIndices = collect($options)
                    ->filter(fn($option) => ($option['correct'] ?? false) === true)
                    ->keys()
                    ->map(fn($index) => (int) $index)
                    ->values()
                    ->all();
                sort($selectedValues);
                sort($correctIndices);
                $isCorrect = $answered && $selectedValues === $correctIndices;
                break;

            case 'text':
                $options = is_array($options) ? $options : [];
                $normalizedAnswer = is_string($userAnswer) ? mb_strtolower(trim($userAnswer)) : '';
                $answered = $normalizedAnswer !== '';
                $correctAnswers = collect($options)
                    ->filter(fn($answer) => is_string($answer) && trim($answer) !== '')
                    ->map(fn($answer) => mb_strtolower(trim($answer)))
                    ->values()
                    ->all();
                $isCorrect = $answered && in_array($normalizedAnswer, $correctAnswers, true);
                break;

            case 'matching':
                $options = is_array($options) ? $options : [];
                $selectedPairs = is_array($userAnswer) ? array_values($userAnswer) : [];
                $answered = count($selectedPairs) === count($options)
                    && collect($selectedPairs)->every(fn($value) => $value !== null && trim((string) $value) !== '');
                if ($answered) {
                    $expectedPairs = array_map(
                        fn($pair) => (string) ($pair['right'] ?? ''),
                        $options
                    );
                    $isCorrect = $selectedPairs === $expectedPairs;
                }
                break;

            case 'sorting':
                $options = is_array($options) ? $options : [];
                $selectedOrder = is_array($userAnswer) ? array_values(array_map('intval', $userAnswer)) : [];
                $answered = count($selectedOrder) === count($options);
                if ($answered) {
                    $correctOrder = collect($options)
                        ->map(function ($option, $index) {
                            return [
                                'index' => (int) $index,
                                'position' => (int) ($option['correctPosition'] ?? $index),
                            ];
                        })
                        ->sortBy('position')
                        ->pluck('index')
                        ->values()
                        ->all();
                    $isCorrect = $selectedOrder === $correctOrder;
                }
                break;

            default:
                throw ValidationException::withMessages([
                    'user_answers' => 'Получен неподдерживаемый тип вопроса при проверке результата.',
                ]);
        }

        return [
            'answered' => $answered,
            'isCorrect' => $isCorrect,
            'score' => $isCorrect ? $maxPoints : 0,
        ];
    }

    private function getCorrectAnswer(string $type, mixed $options): mixed
    {
        $optionList = is_array($options) ? $options : [];

        return match ($type) {
            'single' => collect($optionList)->firstWhere('correct', true)['text'] ?? '',
            'truefalse' => $this->getTrueFalseCorrectValue($options) === 'true' ? 'Да' : 'Нет',
            'multiple' => collect($optionList)
                ->filter(fn($option) => ($option['correct'] ?? false) === true)
                ->pluck('text')
                ->values()
                ->all(),
            'text' => $optionList,
            'matching' => collect($optionList)
                ->map(fn($pair) => sprintf('%s → %s', $pair['left'] ?? '', $pair['right'] ?? ''))
                ->implode('; '),
            'sorting' => collect($optionList)
                ->map(function ($option, $index) {
                    return [
                        'text' => $option['text'] ?? sprintf('Элемент %d', $index + 1),
                        'position' => (int) ($option['correctPosition'] ?? $index),
                    ];
                })
                ->sortBy('position')
                ->values()
                ->map(fn($option, $index) => sprintf('%d. %s', $index + 1, $option['text']))
                ->implode('; '),
            default => '',
        };
    }

    private function formatUserAnswerForDisplay(string $type, mixed $options, mixed $userAnswer): string
    {
        if ($userAnswer === null || $userAnswer === '' || $userAnswer === []) {
            return '';
        }

        $optionList = is_array($options) ? $options : [];

        return match ($type) {
            'single' => $optionList[(int) $userAnswer]['text'] ?? '',
            'truefalse' => (string) $userAnswer === 'true' ? 'Да' : 'Нет',
            'multiple' => collect(is_array($userAnswer) ? $userAnswer : [])
                ->map(fn($index) => $optionList[(int) $index]['text'] ?? sprintf('Вариант %d', ((int) $index) + 1))
                ->implode(', '),
            'text' => (string) $userAnswer,
            'matching' => collect(is_array($userAnswer) ? $userAnswer : [])
                ->map(function ($rightValue, $index) use ($optionList) {
                    $leftValue = $optionList[$index]['left'] ?? sprintf('Элемент %d', $index + 1);
                    return sprintf('%s → %s', $leftValue, (string) $rightValue);
                })
                ->implode('; '),
            'sorting' => collect(is_array($userAnswer) ? $userAnswer : [])
                ->map(function ($itemIndex, $position) use ($optionList) {
                    $itemText = $optionList[(int) $itemIndex]['text'] ?? sprintf('Элемент %d', ((int) $itemIndex) + 1);
                    return sprintf('%d. %s', $position + 1, $itemText);
                })
                ->implode('; '),
            default => is_scalar($userAnswer) ? (string) $userAnswer : '',
        };
    }

    private function calculateGrade(Test $test, int $percentage): string
    {
        $grading = is_array($test->grading) ? $test->grading : [];
        if (!$grading) {
            return 'Не оценено';
        }

        usort($grading, fn($left, $right) => ((int) ($right['minScore'] ?? 0)) <=> ((int) ($left['minScore'] ?? 0)));

        foreach ($grading as $grade) {
            if ($percentage >= (int) ($grade['minScore'] ?? 0)) {
                return (string) ($grade['grade'] ?? 'Не оценено');
            }
        }

        return 'Не оценено';
    }

    private function getTrueFalseCorrectValue(mixed $options): string
    {
        if (is_string($options)) {
            return $options === 'true' ? 'true' : 'false';
        }

        $isListArray = is_array($options) && ($options === [] || array_keys($options) === range(0, count($options) - 1));
        if ($isListArray) {
            if (isset($options[0]) && is_string($options[0]) && in_array($options[0], ['true', 'false'], true)) {
                return $options[0];
            }

            $correctOption = collect($options)->firstWhere('correct', true);
            if (is_array($correctOption)) {
                $text = mb_strtolower(trim((string) ($correctOption['text'] ?? '')));
                if (in_array($text, ['да', 'верно', 'true', '1'], true)) {
                    return 'true';
                }
            }
        }

        return 'false';
    }

    private function buildStudentResultResponse(TestResult $result, Test $test): array
    {
        $showCorrectAnswers = (bool) data_get($test->settings, 'showCorrectAnswersAfterFinish', false);
        $questionResults = is_array($result->question_results) ? $result->question_results : [];

        if (!$showCorrectAnswers) {
            $questionResults = array_map(function (array $questionResult) {
                unset($questionResult['correct_answer']);

                return $questionResult;
            }, $questionResults);
        }

        return [
            'id' => $result->id,
            'test_id' => $result->test_id,
            'testTitle' => $test->title,
            'total_score' => (float) $result->total_score,
            'max_score' => (float) $result->max_score,
            'percentage' => (float) $result->percentage,
            'grade' => $result->grade,
            'time_spent' => (int) $result->time_spent,
            'question_results' => $questionResults,
            'showCorrectAnswers' => $showCorrectAnswers,
        ];
    }
}
