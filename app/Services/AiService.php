<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiService
{
    public const TOTAL_INTERVIEW_QUESTIONS = 6;

    /**
     * Evaluate a candidate's CV text against job requirements using an LLM API
     * (Gemini or OpenAI), with safe JSON parsing and deterministic demo fallback
     * when AI_API_KEY is not configured or an upstream failure occurs.
     *
     * @param  array{
     *     title?: string,
     *     description?: string,
     *     required_skills?: array<int, string>,
     *     min_experience_years?: int,
     *     min_match_score?: int
     * }  $jobDetails
     * @return array{
     *     match_score: int,
     *     matched_skills: list<string>,
     *     missing_skills: list<string>,
     *     summary: string
     * }
     */
    public function evaluateCv(string $cvText, array $jobDetails): array
    {
        $provider = strtolower((string) config('services.ai.provider', 'gemini'));
        $apiKey = trim((string) config('services.ai.api_key', ''));
        $model = trim((string) config('services.ai.model', 'gemini-3.8-flash'));
        $timeout = max(5, (int) config('services.ai.timeout', 30));

        if ($apiKey === '') {
            Log::info('AiService: AI_API_KEY not configured; using safe demo/mock evaluation fallback.');

            return $this->mockEvaluation($cvText, $jobDetails);
        }

        $prompt = $this->buildPrompt($cvText, $jobDetails);

        try {
            $rawContent = match ($provider) {
                'openai' => $this->callOpenAi($apiKey, $model !== '' ? $model : 'gpt-4o-mini', $prompt, $timeout),
                'gemini' => $this->callGemini($apiKey, $model !== '' ? $model : 'gemini-3.8-flash', $prompt, $timeout),
                default => $this->callGemini($apiKey, $model !== '' ? $model : 'gemini-3.8-flash', $prompt, $timeout),
            };

            if ($rawContent === null || trim($rawContent) === '') {
                Log::warning('AiService: Empty response received from LLM API.', [
                    'provider' => $provider,
                    'model' => $model,
                ]);

                return $this->mockEvaluation($cvText, $jobDetails, 'Fallback used due to empty AI API response.');
            }

            $parsed = $this->parseJsonResponse($rawContent);

            if ($parsed === null) {
                Log::warning('AiService: Failed to parse strict JSON from LLM response.', [
                    'provider' => $provider,
                    'model' => $model,
                    'snippet' => mb_substr($rawContent, 0, 300),
                ]);

                return $this->mockEvaluation($cvText, $jobDetails, 'Fallback used because AI response was not valid JSON.');
            }

            return $this->normalizeEvaluation($parsed);
        } catch (Throwable $e) {
            Log::error('AiService: Exception during LLM CV evaluation.', [
                'provider' => $provider,
                'model' => $model,
                'error' => $e->getMessage(),
            ]);

            return $this->mockEvaluation($cvText, $jobDetails, 'Fallback used due to an AI service error.');
        }
    }

    /**
     * Generate the next targeted technical or behavioral interview question.
     *
     * @param  array<string, mixed>  $job
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     */
    public function generateNextInterviewQuestion(
        array $job,
        string $cvText,
        array $history,
        int $questionNumber,
        int $totalQuestions = self::TOTAL_INTERVIEW_QUESTIONS
    ): string {
        $provider = strtolower((string) config('services.ai.provider', 'gemini'));
        $apiKey = trim((string) config('services.ai.api_key', ''));
        $model = trim((string) config('services.ai.model', 'gemini-3.8-flash'));
        $timeout = max(5, (int) config('services.ai.timeout', 30));

        if ($apiKey === '') {
            Log::info('AiService: AI_API_KEY not configured; using demo interview question fallback.', [
                'question_number' => $questionNumber,
            ]);

            return $this->mockInterviewQuestion($job, $cvText, $questionNumber, $totalQuestions);
        }

        $prompt = $this->buildNextQuestionPrompt($job, $cvText, $history, $questionNumber, $totalQuestions);

        try {
            $raw = match ($provider) {
                'openai' => $this->callOpenAi($apiKey, $model !== '' ? $model : 'gpt-4o-mini', $prompt, $timeout, false),
                default => $this->callGemini($apiKey, $model !== '' ? $model : 'gemini-3.8-flash', $prompt, $timeout, false),
            };

            $question = $this->cleanQuestionText((string) $raw);

            if ($question === '') {
                Log::warning('AiService: Empty interview question returned; using fallback.', [
                    'provider' => $provider,
                    'question_number' => $questionNumber,
                ]);

                return $this->mockInterviewQuestion($job, $cvText, $questionNumber, $totalQuestions);
            }

            return $question;
        } catch (Throwable $e) {
            Log::error('AiService: Exception generating next interview question.', [
                'provider' => $provider,
                'question_number' => $questionNumber,
                'error' => $e->getMessage(),
            ]);

            return $this->mockInterviewQuestion($job, $cvText, $questionNumber, $totalQuestions);
        }
    }

    /**
     * Evaluate a completed interview transcript and return strict overall_score & evaluation_report.
     *
     * @param  array<string, mixed>  $job
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     * @return array{overall_score: int, evaluation_report: string}
     */
    public function evaluateInterview(array $job, string $cvText, array $history): array
    {
        $provider = strtolower((string) config('services.ai.provider', 'gemini'));
        $apiKey = trim((string) config('services.ai.api_key', ''));
        $model = trim((string) config('services.ai.model', 'gemini-3.8-flash'));
        $timeout = max(5, (int) config('services.ai.timeout', 30));

        if ($apiKey === '') {
            Log::info('AiService: AI_API_KEY not configured; using demo interview evaluation fallback.');

            return $this->mockInterviewEvaluation($job, $history);
        }

        $prompt = $this->buildInterviewEvaluationPrompt($job, $cvText, $history);

        try {
            $raw = match ($provider) {
                'openai' => $this->callOpenAi($apiKey, $model !== '' ? $model : 'gpt-4o-mini', $prompt, $timeout, true),
                default => $this->callGemini($apiKey, $model !== '' ? $model : 'gemini-3.8-flash', $prompt, $timeout, true),
            };

            if ($raw === null || trim($raw) === '') {
                Log::warning('AiService: Empty interview evaluation response; using fallback.');

                return $this->mockInterviewEvaluation($job, $history, 'Fallback used due to empty AI response.');
            }

            $parsed = $this->parseJsonResponse($raw);

            if ($parsed === null) {
                Log::warning('AiService: Invalid JSON in interview evaluation response; using fallback.', [
                    'snippet' => mb_substr($raw, 0, 300),
                ]);

                return $this->mockInterviewEvaluation($job, $history, 'Fallback used because AI evaluation was not valid JSON.');
            }

            $score = max(0, min(100, (int) round((float) ($parsed['overall_score'] ?? 0))));
            $report = trim((string) ($parsed['evaluation_report'] ?? ''));

            if ($report === '') {
                $report = "Interview evaluated with an overall score of {$score}%.";
            }

            return [
                'overall_score' => $score,
                'evaluation_report' => $report,
            ];
        } catch (Throwable $e) {
            Log::error('AiService: Exception evaluating interview.', [
                'provider' => $provider,
                'error' => $e->getMessage(),
            ]);

            return $this->mockInterviewEvaluation($job, $history, 'Fallback used due to an AI service error.');
        }
    }

    /**
     * Call Google Gemini generateContent REST API.
     */
    protected function callGemini(string $apiKey, string $model, string $prompt, int $timeout, bool $expectJson = true): ?string
    {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $generationConfig = ['temperature' => $expectJson ? 0.1 : 0.4];
        if ($expectJson) {
            $generationConfig['responseMimeType'] = 'application/json';
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            Log::error('AiService: Gemini API request failed.', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return null;
        }

        return data_get($response->json(), 'candidates.0.content.parts.0.text');
    }

    /**
     * Call OpenAI Chat Completions REST API.
     */
    protected function callOpenAi(string $apiKey, string $model, string $prompt, int $timeout, bool $expectJson = true): ?string
    {
        $payload = [
            'model' => $model,
            'temperature' => $expectJson ? 0.1 : 0.4,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => $expectJson
                        ? 'You are an expert technical HR recruiter. Respond with STRICT valid JSON only, with no markdown fences or commentary.'
                        : 'You are a friendly, rigorous senior technical interviewer. Ask exactly ONE clear, concise interview question with no preamble or numbering.',
                ],
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
        ];

        if ($expectJson) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $response = Http::timeout($timeout)
            ->acceptJson()
            ->withToken($apiKey)
            ->post('https://api.openai.com/v1/chat/completions', $payload);

        if (! $response->successful()) {
            Log::error('AiService: OpenAI API request failed.', [
                'status' => $response->status(),
                'body' => mb_substr($response->body(), 0, 500),
            ]);

            return null;
        }

        return data_get($response->json(), 'choices.0.message.content');
    }

    /**
     * Build a strict JSON-only evaluation prompt.
     *
     * @param  array<string, mixed>  $jobDetails
     */
    protected function buildPrompt(string $cvText, array $jobDetails): string
    {
        $title = (string) ($jobDetails['title'] ?? 'Software Developer');
        $description = (string) ($jobDetails['description'] ?? '');
        $skills = implode(', ', $jobDetails['required_skills'] ?? []);
        $minExperience = (int) ($jobDetails['min_experience_years'] ?? 0);

        return <<<PROMPT
Evaluate the following candidate CV against the job requirements and return STRICT JSON only (no markdown, no code fences, no extra text).

Required JSON schema:
{
  "match_score": <integer between 0 and 100>,
  "matched_skills": [<array of required skill strings found in the CV>],
  "missing_skills": [<array of required skill strings missing from the CV>],
  "summary": "<concise 2-line HR summary highlighting strengths and gaps>"
}

Job Details:
- Title: {$title}
- Minimum Experience: {$minExperience} years
- Required Skills: {$skills}
- Description: {$description}

Candidate CV Text:
{$cvText}
PROMPT;
    }

    /**
     * Attempt strict JSON decoding, with fallback stripping of markdown fences
     * and extraction of the outermost JSON object.
     *
     * @return array<string, mixed>|null
     */
    protected function parseJsonResponse(string $rawContent): ?array
    {
        $cleaned = trim($rawContent);

        // First attempt direct decode
        $decoded = json_decode($cleaned, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Strip markdown code fences (```json ... ```)
        $withoutFences = preg_replace('/^```(?:json)?\s*/i', '', $cleaned) ?? $cleaned;
        $withoutFences = preg_replace('/\s*```$/', '', trim($withoutFences)) ?? $withoutFences;

        $decoded = json_decode($withoutFences, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Extract outermost {...} JSON block as final fallback
        if (preg_match('/\{.*\}/s', $withoutFences, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Normalize parsed JSON fields to match the strict return contract.
     *
     * @param  array<string, mixed>  $data
     * @return array{
     *     match_score: int,
     *     matched_skills: list<string>,
     *     missing_skills: list<string>,
     *     summary: string
     * }
     */
    protected function normalizeEvaluation(array $data): array
    {
        $score = (int) round((float) ($data['match_score'] ?? 0));
        $score = max(0, min(100, $score));

        $matched = $this->normalizeStringList($data['matched_skills'] ?? []);
        $missing = $this->normalizeStringList($data['missing_skills'] ?? []);
        $summary = trim((string) ($data['summary'] ?? ''));

        if ($summary === '') {
            $summary = "Automated evaluation complete with a {$score}% match score.";
        }

        return [
            'match_score' => $score,
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'summary' => $summary,
        ];
    }

    /**
     * Safe deterministic demo/mock evaluation when AI_API_KEY is missing or unreachable.
     *
     * @param  array<string, mixed>  $jobDetails
     * @return array{
     *     match_score: int,
     *     matched_skills: list<string>,
     *     missing_skills: list<string>,
     *     summary: string
     * }
     */
    protected function mockEvaluation(string $cvText, array $jobDetails, ?string $reasonNote = null): array
    {
        $requiredSkills = $this->normalizeStringList($jobDetails['required_skills'] ?? []);
        $haystack = mb_strtolower($cvText);

        $matched = [];
        $missing = [];

        foreach ($requiredSkills as $skill) {
            $needle = mb_strtolower($skill);
            $pattern = '/(?<![a-z0-9])' . preg_quote($needle, '/') . '(?![a-z0-9])/i';

            if ($needle !== '' && (preg_match($pattern, $haystack) === 1 || str_contains($haystack, $needle))) {
                $matched[] = $skill;
            } else {
                $missing[] = $skill;
            }
        }

        $totalSkills = count($requiredSkills);
        if ($totalSkills > 0) {
            $ratio = count($matched) / $totalSkills;
            $score = (int) round($ratio * 100);
        } else {
            $score = $haystack !== '' ? 70 : 0;
        }

        $score = max(0, min(100, $score));
        $title = (string) ($jobDetails['title'] ?? 'this position');

        $line1 = "[Demo Mode] Matched " . count($matched) . " of {$totalSkills} required skills for {$title} ({$score}% keyword match).";
        $line2 = $reasonNote
            ?? (empty($missing)
                ? 'Candidate CV covers all listed technical skills and is ready for further screening.'
                : 'Missing skills to probe during review: ' . implode(', ', array_slice($missing, 0, 4)) . '.');

        return [
            'match_score' => $score,
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'summary' => "{$line1}\n{$line2}",
        ];
    }

    /**
     * Build prompt for generating the next single interview question.
     *
     * @param  array<string, mixed>  $job
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     */
    protected function buildNextQuestionPrompt(
        array $job,
        string $cvText,
        array $history,
        int $questionNumber,
        int $totalQuestions
    ): string {
        $title = (string) ($job['title'] ?? 'Software Developer');
        $skills = implode(', ', $job['required_skills'] ?? []);
        $minExp = (int) ($job['min_experience_years'] ?? 0);
        $transcript = $this->formatTranscript($history);
        $cvSnippet = mb_substr($cvText, 0, 4000);

        $focus = match (true) {
            $questionNumber === 1 => 'Start with a warm, role-specific opening question exploring their most relevant past project or experience.',
            $questionNumber <= 4 => 'Ask a deep, targeted technical question based on the job requirements and their CV (avoid repeating prior topics).',
            $questionNumber === 5 => 'Ask a practical system design, debugging, or trade-off question relevant to this role.',
            default => 'Ask a behavioral or engineering collaboration question to wrap up the interview.',
        };

        return <<<PROMPT
You are conducting an automated technical interview for the position of "{$title}".
Ask Question {$questionNumber} of {$totalQuestions}.

Rules:
- Ask EXACTLY ONE concise, natural interview question.
- Do NOT include question numbers, greetings like "Sure!", or extra explanations.
- Goal for this turn: {$focus}

Job Details:
- Required Skills: {$skills}
- Minimum Experience: {$minExp} years

Candidate CV Summary/Text:
{$cvSnippet}

Conversation So Far:
{$transcript}
PROMPT;
    }

    /**
     * Build strict JSON prompt for evaluating a completed interview transcript.
     *
     * @param  array<string, mixed>  $job
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     */
    protected function buildInterviewEvaluationPrompt(array $job, string $cvText, array $history): string
    {
        $title = (string) ($job['title'] ?? 'Software Developer');
        $skills = implode(', ', $job['required_skills'] ?? []);
        $transcript = $this->formatTranscript($history);
        $cvSnippet = mb_substr($cvText, 0, 4000);

        return <<<PROMPT
Evaluate the following completed candidate interview for the role of "{$title}" and return STRICT JSON only (no markdown fences, no commentary).

Required JSON schema:
{
  "overall_score": <integer between 0 and 100>,
  "evaluation_report": "<structured HR report with clear sections for Strengths, Weaknesses, and Hiring Recommendation (Strong Hire / Hire / Hold / No Hire)>"
}

Required Skills: {$skills}

Candidate CV Snippet:
{$cvSnippet}

Full Interview Transcript:
{$transcript}
PROMPT;
    }

    /**
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     */
    protected function formatTranscript(array $history): string
    {
        if (empty($history)) {
            return '(No messages yet)';
        }

        $lines = [];
        foreach ($history as $entry) {
            $speaker = ($entry['sender'] ?? 'candidate') === 'ai' ? 'Interviewer' : 'Candidate';
            $message = trim((string) ($entry['message'] ?? ''));
            if ($message !== '') {
                $lines[] = "{$speaker}: {$message}";
            }
        }

        return implode("\n", $lines);
    }

    protected function cleanQuestionText(string $raw): string
    {
        $text = trim($raw);
        $text = trim($text, "\"'");
        $text = preg_replace('/^(?:Question\s*\d+\s*(?:of\s*\d+)?\s*[:.-]\s*)/i', '', $text) ?? $text;

        return trim($text);
    }

    /**
     * Deterministic demo-mode question bank tailored to the job title and skills.
     *
     * @param  array<string, mixed>  $job
     */
    protected function mockInterviewQuestion(array $job, string $cvText, int $questionNumber, int $totalQuestions): string
    {
        $title = (string) ($job['title'] ?? 'this role');
        $skills = $this->normalizeStringList($job['required_skills'] ?? []);
        $primarySkill = $skills[0] ?? 'your primary tech stack';
        $secondarySkill = $skills[1] ?? 'relational databases and APIs';
        $thirdSkill = $skills[2] ?? 'system architecture';

        $questions = [
            1 => "Welcome to your interview for the {$title} role. Could you walk me through a recent project where you used {$primarySkill} and highlight the impact you delivered?",
            2 => "How do you structure and design maintainable applications using {$primarySkill} and {$secondarySkill} to prevent bottlenecks as traffic grows?",
            3 => "Tell me about a challenging bug or performance issue you encountered involving {$secondarySkill}. How did you diagnose the root cause and verify the fix?",
            4 => "What best practices do you follow for testing, security, and error handling when integrating {$thirdSkill} into production workflows?",
            5 => "Imagine a feature you shipped starts failing intermittently under load in production. Walk me through your step-by-step triage and recovery approach.",
            6 => "Finally, tell me about a time you disagreed with a technical decision on a team. How did you handle the conversation and what was the outcome?",
            7 => "Do you have a brief example of how you quickly learned a new tool or framework to solve an urgent delivery challenge?",
        ];

        $index = max(1, min($totalQuestions, $questionNumber));

        return $questions[$index] ?? $questions[6];
    }

    /**
     * Safe deterministic interview evaluation fallback when AI_API_KEY is missing or unreachable.
     *
     * @param  array<string, mixed>  $job
     * @param  array<int, array{sender: string, message: string, question_number?: int|null}>  $history
     * @return array{overall_score: int, evaluation_report: string}
     */
    protected function mockInterviewEvaluation(array $job, array $history, ?string $reasonNote = null): array
    {
        $candidateReplies = array_values(array_filter(
            $history,
            fn (array $entry) => ($entry['sender'] ?? '') === 'candidate'
        ));

        $answerCount = count($candidateReplies);
        $combinedText = mb_strtolower(implode(' ', array_map(
            fn (array $entry) => (string) ($entry['message'] ?? ''),
            $candidateReplies
        )));

        $wordCount = str_word_count($combinedText);
        $skills = $this->normalizeStringList($job['required_skills'] ?? []);
        $mentionedSkills = [];
        foreach ($skills as $skill) {
            if (str_contains($combinedText, mb_strtolower($skill))) {
                $mentionedSkills[] = $skill;
            }
        }

        $depthScore = min(40, (int) round($wordCount / 3));
        $skillScore = count($skills) > 0
            ? (int) round((count($mentionedSkills) / count($skills)) * 35)
            : 25;
        $completionScore = min(25, $answerCount * 5);

        $score = max(25, min(95, $depthScore + $skillScore + $completionScore));

        $recommendation = match (true) {
            $score >= 80 => 'Strong Hire',
            $score >= 65 => 'Hire',
            $score >= 50 => 'Hold (Needs Further Technical Screen)',
            default => 'No Hire',
        };

        $strengths = empty($mentionedSkills)
            ? "- Completed {$answerCount} interview responses clearly and professionally."
            : '- Referenced relevant required technologies: ' . implode(', ', $mentionedSkills) . ".\n- Completed {$answerCount} structured responses ({$wordCount} total words).";

        $weaknesses = count($mentionedSkills) < count($skills)
            ? '- Did not explicitly demonstrate hands-on depth in: ' . implode(', ', array_diff($skills, $mentionedSkills)) . '.'
            : '- Automated demo evaluation cannot fully verify live coding depth; consider a brief final team review.';

        $header = $reasonNote ? "[Demo Fallback — {$reasonNote}]\n\n" : "[Demo Mode Evaluation]\n\n";

        $report = "{$header}Strengths:\n{$strengths}\n\nWeaknesses:\n{$weaknesses}\n\nHiring Recommendation:\n{$recommendation} (Score: {$score}/100)";

        return [
            'overall_score' => $score,
            'evaluation_report' => $report,
        ];
    }

    /**
     * @return list<string>
     */
    protected function normalizeStringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];
        foreach ($value as $entry) {
            if (is_scalar($entry)) {
                $trimmed = trim((string) $entry);
                if ($trimmed !== '') {
                    $items[] = $trimmed;
                }
            }
        }

        return array_values(array_unique($items));
    }
}
