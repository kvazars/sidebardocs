<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class LlmController extends Controller
{
    public function streamEditorContent(Request $request)
    {
        $timeout = max(60, (int) config('services.llm.timeout', 60));
        @set_time_limit($timeout + 5);

        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:10000'],
            'image' => ['nullable', 'string', 'max:6291456'], // data URL изображения (до ~6 МБ base64)
        ]);

        $endpoint = config('services.llm.chat_stream_url');

        if (!$endpoint) {
            return response()->json([
                'success' => false,
                'message' => 'LLM-сервис не настроен',
            ], 503);
        }

        $payload = [
            'prompt' => $this->buildEditorPrompt($validated['prompt']),
        ];

        // Если передано изображение — прикладываем его к запросу.
        // Формат: data:image/png;base64,... или обычный URL
        if (!empty($validated['image'])) {
            $payload['image'] = $validated['image'];
        }

        try {
            $upstream = Http::withHeaders([
                'Accept' => 'text/event-stream, application/json, text/plain',
            ])
                ->connectTimeout((int) config('services.llm.connect_timeout', 10))
                ->timeout($timeout)
                ->withOptions(['stream' => true])
                ->send('POST', $endpoint, [
                    'json' => $payload,
                ]);
        } catch (Throwable $exception) {
            Log::warning('LLM-сервис недоступен: ' . $exception->getMessage(), [
                'url' => $endpoint,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'LLM-сервис временно недоступен. Попробуйте позже.',
            ], 503);
        }

        if (!$upstream->successful()) {
            return response()->json([
                'success' => false,
                'message' => $this->extractErrorMessage($upstream->body()),
            ], 502);
        }

        $body = $upstream->toPsrResponse()->getBody();

        return response()->stream(function () use ($body) {
            $buffer = '';
            $mode = 'unknown';

            try {
                while (!$body->eof()) {
                    $chunk = $body->read(4096);

                    if ($chunk === '') {
                        usleep(50000);
                        continue;
                    }

                    $buffer .= $chunk;
                    $text = $this->drainStreamBuffer($buffer, $mode, false);

                    if ($text === '') {
                        continue;
                    }

                    echo $text;
                    $this->flushStream();
                }

                $tail = $this->drainStreamBuffer($buffer, $mode, true);
                if ($tail !== '') {
                    echo $tail;
                    $this->flushStream();
                }
            } catch (Throwable $exception) {
                Log::warning('Ошибка потока LLM: ' . $exception->getMessage());
            }
        }, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function buildEditorPrompt(string $prompt): string
    {
        return trim(
            "Ты создаешь содержимое документа для редактора Editor.js.\n" .
                "Отвечай приоритетно на русском языке. Английский допускается частично, когда это уместно для терминов, названий, ссылок или отдельных формулировок.\n" .
                "Верни только HTML-фрагмент без markdown-оберток, без комментариев и без пояснений до или после HTML.\n" .
                "Используй только безопасные теги содержимого: p, h2, h3, h4, ul, ol, li, a, strong, em, b, i, u, code, pre, blockquote, table, thead, tbody, tr, th, td, br.\n" .
                "Если уместно, используй списки, заголовки, ссылки, таблицы и цитаты.\n" .
                "Не добавляй html, body, script, style, iframe.\n\n" .
                "Запрос пользователя:\n" .
                trim($prompt)
        );
    }

    private function extractErrorMessage(string $body): string
    {
        $decoded = $this->unwrapJson($body);

        if (is_array($decoded)) {
            // Рекурсивно ищем человекочитаемый текст ошибки.
            // Ответ может быть многослойным конвертом:
            // {"ok":false,"body":"{\"error\":\"{\\\"error\\\":{...}}\"}"}
            $text = $this->extractErrorText($decoded);
            if ($text !== '') {
                return $text;
            }
        }

        // Не-JSON ответ (HTML-страница ошибки и т.п.) — берём начало тела
        $plain = trim(strip_tags($body));
        if ($plain !== '') {
            return mb_substr($plain, 0, 300);
        }

        return 'LLM-сервис вернул ошибку';
    }

    /**
     * Рекурсивно разворачивает вложенные JSON-строки.
     * {"error":"{\"message\":\"...\"}"} -> {"error":{"message":"..."}}
     */
    private function unwrapJson(mixed $value): mixed
    {
        if (is_string($value) && trim($value) !== '') {
            $trimmed = trim($value);

            // Разворачиваем только строки, похожие на JSON-объект или массив
            if (
                (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) ||
                (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']'))
            ) {
                $decoded = json_decode($trimmed, true);

                if (json_last_error() === JSON_ERROR_NONE) {
                    return $this->unwrapJson($decoded);
                }
            }

            return $value;
        }

        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $result[$key] = $this->unwrapJson($item);
            }

            return $result;
        }

        return $value;
    }

    private function extractErrorText(mixed $value): string
    {
        if (is_string($value)) {
            $text = trim($value);
            // Игнорируем шум вроде "[DONE]" или чистых чисел-статусов
            return ($text === '' || $text === '[DONE]' || ctype_digit($text))
                ? ''
                : $text;
        }

        if (is_array($value)) {
            // Приоритет: сначала «человекочитаемые» ключи ошибок
            foreach (['message', 'error', 'detail', 'text', 'content', 'body'] as $key) {
                if (array_key_exists($key, $value)) {
                    $text = $this->extractErrorText($value[$key]);
                    if ($text !== '') {
                        return $text;
                    }
                }
            }

            // Иначе — первый непустой элемент
            foreach ($value as $item) {
                $text = $this->extractErrorText($item);
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return '';
    }

    private function drainStreamBuffer(string &$buffer, string &$mode, bool $final): string
    {
        if ($mode === 'unknown') {
            $mode = $this->detectStreamMode($buffer, $final);
        }

        if ($mode === 'unknown') {
            return '';
        }

        if ($mode === 'raw') {
            $output = $buffer;
            $buffer = '';

            return $output;
        }

        $output = '';

        while (($position = strpos($buffer, "\n")) !== false) {
            $line = substr($buffer, 0, $position);
            $buffer = substr($buffer, $position + 1);
            $output .= $this->extractTextFromLine(rtrim($line, "\r"));
        }

        if ($final && $buffer !== '') {
            $output .= $this->extractTextFromLine(rtrim($buffer, "\r"));
            $buffer = '';
        }

        return $output;
    }

    private function detectStreamMode(string $buffer, bool $final): string
    {
        $trimmed = ltrim($buffer);

        if ($trimmed === '') {
            return $final ? 'raw' : 'unknown';
        }

        if (str_starts_with($trimmed, 'data:')) {
            return 'sse';
        }

        $firstChar = $trimmed[0];
        if ($firstChar === '{' || $firstChar === '[') {
            return (str_contains($buffer, "\n") || $final)
                ? 'jsonl'
                : 'unknown';
        }

        if (str_contains($trimmed, '<') || strlen($buffer) >= 64 || $final) {
            return 'raw';
        }

        return 'unknown';
    }

    private function extractTextFromLine(string $line): string
    {
        if ($line === '' || str_starts_with($line, ':')) {
            return '';
        }

        if (
            str_starts_with($line, 'event:') ||
            str_starts_with($line, 'id:') ||
            str_starts_with($line, 'retry:')
        ) {
            return '';
        }

        $payload = str_starts_with($line, 'data:')
            ? ltrim(substr($line, 5))
            : $line;

        if ($payload === '' || $payload === '[DONE]') {
            return '';
        }

        $decoded = json_decode($payload, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $this->extractTextFromDecoded($decoded);
        }

        return $payload;
    }

    private function extractTextFromDecoded(mixed $payload): string
    {
        if (is_string($payload)) {
            return $payload;
        }

        if (!is_array($payload)) {
            return '';
        }

        foreach (['html', 'content', 'text', 'response', 'answer', 'token'] as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $text = $this->extractTextFromDecoded($payload[$key]);
            if ($text !== '') {
                return $text;
            }
        }

        foreach (['delta', 'message', 'data'] as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $text = $this->extractTextFromDecoded($payload[$key]);
            if ($text !== '') {
                return $text;
            }
        }

        if (isset($payload['choices']) && is_array($payload['choices'])) {
            $parts = [];
            foreach ($payload['choices'] as $choice) {
                $text = $this->extractTextFromDecoded($choice);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }

            if ($parts !== []) {
                return implode('', $parts);
            }
        }

        if (array_is_list($payload)) {
            $parts = [];
            foreach ($payload as $item) {
                $text = $this->extractTextFromDecoded($item);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }

            return implode('', $parts);
        }

        return '';
    }

    private function flushStream(): void
    {
        if (function_exists('ob_flush')) {
            @ob_flush();
        }

        flush();
    }
}
