<?php

namespace App\Services;

use App\Exceptions\PlannerException;
use App\Exceptions\TruncatedException;
use Illuminate\Support\Facades\Http;

/**
 * Shared MiniMax chat-completion client.
 *
 * Two things about this provider drive the shape of this class: it answers HTTP
 * 200 even when the request failed (the real status hides in base_resp), and
 * M2 emits <think> reasoning before its answer that must be stripped.
 */
class MiniMax
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws PlannerException
     */
    public function chat(array $messages, int $maxTokens = 8192): string
    {
        $key = config('kairi.minimax.key');

        if (! $key) {
            throw new PlannerException('Server missing MINIMAX_API_KEY.');
        }

        $response = Http::withToken($key)
            ->timeout(config('kairi.minimax.timeout'))
            ->acceptJson()
            ->post(config('kairi.minimax.url'), [
                'model' => config('kairi.minimax.model'),
                'messages' => $messages,
                'max_tokens' => $maxTokens,
            ]);

        if ($response->failed()) {
            throw new PlannerException("AI generation failed ({$response->status()}) — try again in a moment.");
        }

        $json = $response->json();

        // A 200 with a non-zero base_resp status is still a failure.
        $status = data_get($json, 'base_resp.status_code');
        if ($status !== null && $status !== 0) {
            throw new PlannerException(sprintf(
                'MiniMax error %s: %s', $status, data_get($json, 'base_resp.status_msg', 'unknown')
            ));
        }

        if (data_get($json, 'choices.0.finish_reason') === 'length') {
            throw new TruncatedException;
        }

        $text = (string) data_get($json, 'choices.0.message.content', '');

        return trim(preg_replace('/<think>.*?<\/think>/s', '', $text));
    }

    /**
     * Run a call, retrying once with a bigger token budget. M2's thinking length
     * varies run to run, so a first attempt can truncate where a second won't.
     *
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws PlannerException
     */
    public function chatWithRetry(array $messages, int $firstBudget, int $secondBudget): string
    {
        try {
            return $this->chat($messages, $firstBudget);
        } catch (PlannerException $e) {
            report($e);

            return $this->chat($messages, $secondBudget);
        }
    }

    /**
     * Pull the first JSON object out of model output, which may arrive fenced
     * or with prose around it.
     *
     * @return array<string, mixed>
     *
     * @throws PlannerException
     */
    public function extractJson(string $text): array
    {
        if (! preg_match('/\{.*\}/s', $text, $match)) {
            throw new PlannerException('AI returned no parseable answer — try again.');
        }

        try {
            return json_decode($match[0], true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new PlannerException('AI returned malformed JSON — try again.');
        }
    }
}
