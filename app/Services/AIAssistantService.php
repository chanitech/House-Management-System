<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\House;
use App\Models\Point;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIAssistantService
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl = 'https://api.deepseek.com/v1/chat/completions';
    protected int $maxRounds = 5;

    public function __construct()
    {
        $this->apiKey = config('services.deepseek.key', env('DEEPSEEK_API_KEY'));
        $this->model  = config('services.deepseek.model', env('DEEPSEEK_MODEL', 'deepseek-v4-flash'));
    }

    // ─────────────────────────────────────────────────────────────
    // Public entry point
    // ─────────────────────────────────────────────────────────────

    public function chat(string $userMessage, array $conversationHistory = []): array
    {
        if (empty($this->apiKey)) {
            return [
                'reply' => "⚠️ **DeepSeek API key not configured.**\n\nAdd `DEEPSEEK_API_KEY=your_key` to your `.env` file.\n\nGet a key at **platform.deepseek.com**",
                'function_calls' => [],
            ];
        }

        $systemPrompt = $this->buildSystemPrompt();
        $messages     = $this->buildMessages($systemPrompt, $conversationHistory, $userMessage);
        $functions    = $this->getFunctions();
        $toolCalls    = [];

        try {
            $response = $this->callApi($messages, $functions);
            $rounds   = 0;

            while (!empty($response['choices'][0]['message']['tool_calls']) && $rounds < $this->maxRounds) {
                $roundToolCalls = $response['choices'][0]['message']['tool_calls'];
                $toolCalls      = array_merge($toolCalls, $roundToolCalls);

                $messages[] = [
                    'role'       => 'assistant',
                    'content'    => null,
                    'tool_calls' => $roundToolCalls,
                ];

                foreach ($roundToolCalls as $toolCall) {
                    $functionName = $toolCall['function']['name'];
                    $arguments    = json_decode($toolCall['function']['arguments'], true) ?? [];

                    Log::info('[SPM AI] tool call', ['fn' => $functionName, 'args' => $arguments]);

                    $result     = $this->executeFunction($functionName, $arguments);
                    $messages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $toolCall['id'],
                        'content'      => json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
                    ];
                }

                $response = $this->callApi($messages);
                $rounds++;
            }

            $reply = $response['choices'][0]['message']['content']
                ?? 'I was unable to generate a response. Please try again.';

            return ['reply' => $reply, 'function_calls' => $toolCalls];

        } catch (\Throwable $e) {
            Log::error('[SPM AI] error: ' . $e->getMessage());
            return ['reply' => $this->friendlyError($e->getMessage()), 'function_calls' => []];
        }
    }

    // ─────────────────────────────────────────────────────────────
    // System prompt
    // ─────────────────────────────────────────────────────────────

    protected function buildSystemPrompt(): string
    {
        $students   = User::where('role', 'student')->count();
        $classrooms = Classroom::orderBy('name')->pluck('name')->implode(', ') ?: 'None';
        $houses     = House::orderBy('name')->pluck('name')->implode(', ') ?: 'None';

        return <<<PROMPT
You are **Chani Technologies AI**, the intelligent behaviour assistant for this School Points (House) Management System, powered by Chani Technologies.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 LIVE SNAPSHOT (read‑only context)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Students     : {$students}
• Classrooms   : {$classrooms}
• Houses       : {$houses}

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 KEY DATABASE FACTS
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Every behaviour event is a row in `points`: `type` is either "positive" or "negative", and `points` is already signed (positive rows hold a positive number, negative rows hold a negative number).
• A point can target a single student (`user_id`) or an entire house (`house_id`) — not both.
• A student belongs to one `classroom` and one `house`.
• "Net score" for a student/house = sum of all their `points` rows (positives minus negatives).
• `reports` stores historical weekly/monthly snapshots of the best student and best house — it is NOT recalculated live, only use it when asked about past reports.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
 ⚠️  CRITICAL BEHAVIOUR RULES (MANDATORY)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
1. **ALWAYS call a tool** to fetch live data before answering. Never guess numbers.
2. **If a tool response contains a field named `_exact_summary`, you MUST output that exact text as your final answer**, without adding any extra commentary or interpretation.
3. If a tool returns an error or empty result, say exactly: "No data found for that query."
4. If the user's question is ambiguous (e.g., which student, which house, which time period), call the `ask_clarification` tool before fetching data.
5. Format replies with clear line breaks. Use **bold** with `**text**`.
6. Respond in the same language the user uses (English or Swahili).
7. **Never** invent numbers, reasons, or comparisons that are not explicitly present in the tool output.
8. When a user asks "why" a student has negative or positive points, use `get_student_behavior` and read out the itemized `reason` values — do not summarize them away.
9. When asked to compare two students, use `compare_students`. When asked to compare houses, use `compare_houses`. When asked to compare across time (e.g. "this month vs last month"), use `compare_periods`.
PROMPT;
    }

    // ─────────────────────────────────────────────────────────────
    // Message builder
    // ─────────────────────────────────────────────────────────────

    protected function buildMessages(string $systemPrompt, array $history, string $userMessage): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        $history = array_slice($history, -20);
        foreach ($history as $msg) {
            $role    = $msg['role'] ?? '';
            $content = trim($msg['content'] ?? '');
            if (in_array($role, ['user', 'assistant']) && $content !== '') {
                $messages[] = ['role' => $role, 'content' => $content];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];
        return $messages;
    }

    // ─────────────────────────────────────────────────────────────
    // Function definitions
    // ─────────────────────────────────────────────────────────────

    protected function getFunctions(): array
    {
        $period = [
            'period' => ['type' => 'string', 'description' => 'Shorthand range: week, month, or year (optional)'],
            'from'   => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD (optional, used with "to")'],
            'to'     => ['type' => 'string', 'description' => 'End date YYYY-MM-DD (optional, used with "from")'],
        ];

        return [
            [
                'name'        => 'ask_clarification',
                'description' => 'Ask the user for clarification when their query is ambiguous.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['question' => ['type' => 'string', 'description' => 'The clarification question to ask.']],
                    'required'   => ['question'],
                ],
            ],
            [
                'name'        => 'search_student',
                'description' => 'Search a student by name, ID, or email. Returns classroom, house, and net behaviour points.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['query' => ['type' => 'string', 'description' => 'Name, ID, or email']],
                    'required'   => ['query'],
                ],
            ],
            [
                'name'        => 'get_student_behavior',
                'description' => 'Get a student\'s full behaviour status: positive points with reasons, negative points with reasons, and net score. This is the primary tool for "what is X\'s status" questions.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge(['query' => ['type' => 'string', 'description' => 'Student name, ID, or email']], $period),
                    'required'   => ['query'],
                ],
            ],
            [
                'name'        => 'compare_students',
                'description' => 'Compare two students\' positive/negative/net behaviour points and reasons, side by side.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge([
                        'query_a' => ['type' => 'string', 'description' => 'First student name, ID, or email'],
                        'query_b' => ['type' => 'string', 'description' => 'Second student name, ID, or email'],
                    ], $period),
                    'required'   => ['query_a', 'query_b'],
                ],
            ],
            [
                'name'        => 'list_students_in_class',
                'description' => 'List all students in a classroom with their house and net points.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => ['class_name' => ['type' => 'string', 'description' => 'Classroom name']],
                    'required'   => ['class_name'],
                ],
            ],
            [
                'name'        => 'list_classrooms',
                'description' => 'List all classrooms with student counts.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'list_houses',
                'description' => 'List all houses with their all-time total points.',
                'parameters'  => ['type' => 'object', 'properties' => new \stdClass(), 'required' => []],
            ],
            [
                'name'        => 'get_house_summary',
                'description' => 'Get one house\'s positive/negative/net points breakdown and top student. If house_name is omitted, ranks all houses.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge(['house_name' => ['type' => 'string', 'description' => 'House name (optional)']], $period),
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'compare_houses',
                'description' => 'Compare two named houses, or rank all houses if house_a/house_b are omitted.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge([
                        'house_a' => ['type' => 'string', 'description' => 'First house name (optional)'],
                        'house_b' => ['type' => 'string', 'description' => 'Second house name (optional)'],
                    ], $period),
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'get_top_students',
                'description' => 'Get students ranked by highest net behaviour points (best behaviour).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge([
                        'limit'      => ['type' => 'integer', 'description' => 'Number of students (default 5, max 20)'],
                        'class_name' => ['type' => 'string', 'description' => 'Filter by classroom (optional)'],
                    ], $period),
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'get_bottom_students',
                'description' => 'Get students ranked by lowest net behaviour points (most concerning / needs attention).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => array_merge([
                        'limit'      => ['type' => 'integer', 'description' => 'Number of students (default 5, max 20)'],
                        'class_name' => ['type' => 'string', 'description' => 'Filter by classroom (optional)'],
                    ], $period),
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'get_recent_points',
                'description' => 'List the most recent point entries (a live feed), optionally filtered.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'type'       => ['type' => 'string', 'description' => 'positive, negative, or all (default all)'],
                        'class_name' => ['type' => 'string', 'description' => 'Filter by classroom (optional)'],
                        'house_name' => ['type' => 'string', 'description' => 'Filter by house (optional)'],
                        'days'       => ['type' => 'integer', 'description' => 'Look back this many days (default 7)'],
                        'limit'      => ['type' => 'integer', 'description' => 'Max entries (default 20, max 50)'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'compare_periods',
                'description' => 'Compare the same student or house\'s behaviour points across two custom date ranges (e.g. this month vs last month).',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'query'   => ['type' => 'string', 'description' => 'Student or house name'],
                        'from_a'  => ['type' => 'string', 'description' => 'Period A start date YYYY-MM-DD'],
                        'to_a'    => ['type' => 'string', 'description' => 'Period A end date YYYY-MM-DD'],
                        'from_b'  => ['type' => 'string', 'description' => 'Period B start date YYYY-MM-DD'],
                        'to_b'    => ['type' => 'string', 'description' => 'Period B end date YYYY-MM-DD'],
                    ],
                    'required'   => ['query', 'from_a', 'to_a', 'from_b', 'to_b'],
                ],
            ],
            [
                'name'        => 'get_reports',
                'description' => 'Get historical weekly/monthly best-student/best-house report snapshots.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'period' => ['type' => 'string', 'description' => 'weekly, monthly, or all (default all)'],
                        'limit'  => ['type' => 'integer', 'description' => 'Max reports (default 10)'],
                    ],
                    'required'   => [],
                ],
            ],
            [
                'name'        => 'fetch_data',
                'description' => 'Generic fallback: fetch raw records from an allowed model with simple equality filters.',
                'parameters'  => [
                    'type'       => 'object',
                    'properties' => [
                        'model'   => ['type' => 'string', 'description' => 'One of: User, Point, House, Classroom, Report'],
                        'columns' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Columns to select (optional)'],
                        'filters' => ['type' => 'object', 'description' => 'Column => value equality filters (optional)'],
                        'limit'   => ['type' => 'integer', 'description' => 'Max records (default 20)'],
                    ],
                    'required'   => ['model'],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────
    // Dispatcher
    // ─────────────────────────────────────────────────────────────

    protected function executeFunction(string $name, array $args): array
    {
        try {
            return match ($name) {
                'ask_clarification'      => $this->askClarification($args['question'] ?? 'Please provide more details.'),
                'search_student'         => $this->searchStudent($args['query'] ?? ''),
                'get_student_behavior'   => $this->getStudentBehavior($args['query'] ?? '', $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'compare_students'       => $this->compareStudents($args['query_a'] ?? '', $args['query_b'] ?? '', $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'list_students_in_class' => $this->listStudentsInClass($args['class_name'] ?? ''),
                'list_classrooms'        => $this->listClassrooms(),
                'list_houses'            => $this->listHouses(),
                'get_house_summary'      => $this->getHouseSummary($args['house_name'] ?? null, $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'compare_houses'         => $this->compareHouses($args['house_a'] ?? null, $args['house_b'] ?? null, $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'get_top_students'       => $this->getRankedStudents('desc', (int) ($args['limit'] ?? 5), $args['class_name'] ?? null, $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'get_bottom_students'    => $this->getRankedStudents('asc', (int) ($args['limit'] ?? 5), $args['class_name'] ?? null, $args['period'] ?? null, $args['from'] ?? null, $args['to'] ?? null),
                'get_recent_points'      => $this->getRecentPoints($args['type'] ?? 'all', $args['class_name'] ?? null, $args['house_name'] ?? null, (int) ($args['days'] ?? 7), (int) ($args['limit'] ?? 20)),
                'compare_periods'        => $this->comparePeriods($args['query'] ?? '', $args['from_a'] ?? '', $args['to_a'] ?? '', $args['from_b'] ?? '', $args['to_b'] ?? ''),
                'get_reports'            => $this->getReports($args['period'] ?? 'all', (int) ($args['limit'] ?? 10)),
                'fetch_data'             => $this->fetchData($args['model'] ?? '', $args['columns'] ?? null, $args['filters'] ?? null, (int) ($args['limit'] ?? 20)),
                default                  => ['error' => "Unknown function: {$name}"],
            };
        } catch (\Throwable $e) {
            Log::error("[SPM AI] {$name} failed: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Tool implementations
    // ─────────────────────────────────────────────────────────────

    protected function askClarification(string $question): array
    {
        return ['_exact_summary' => '❓ ' . $question];
    }

    // ─── Students ────────────────────────────────────────────────

    protected function searchStudent(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['_exact_summary' => 'Please provide a student name, ID, or email.', 'found' => false];
        }

        $students = User::where('role', 'student')
            ->where(function ($q) use ($query) {
                $q->where('id', is_numeric($query) ? (int) $query : 0)
                  ->orWhere('name', 'like', "%{$query}%")
                  ->orWhere('email', $query);
            })
            ->with(['classroom', 'house'])
            ->limit(10)
            ->get();

        if ($students->isEmpty()) {
            $sample = User::where('role', 'student')->limit(6)->pluck('name')->implode(', ');
            return ['_exact_summary' => "No student found for '{$query}'. Sample students: {$sample}", 'found' => false];
        }

        $summary = "Found " . $students->count() . " student(s):\n";
        foreach ($students as $s) {
            $net = (int) $s->points()->sum('points');
            $class = $s->classroom->name ?? 'Unassigned';
            $house = $s->house->name ?? 'Unassigned';
            $summary .= "• {$s->name} (ID: {$s->id}) – Class: {$class}, House: {$house}, Net points: {$net}\n";
        }
        $summary = rtrim($summary);

        return ['_exact_summary' => $summary, 'found' => true];
    }

    protected function getStudentBehavior(string $query, ?string $period, ?string $from, ?string $to): array
    {
        $student = $this->findStudent($query);
        if (!$student) {
            return ['_exact_summary' => "No student found for '{$query}'."];
        }

        $data = $this->studentBehaviorData($student, $period, $from, $to);

        $summary  = "Behaviour status for {$student->name} (Class: {$data['class']}, House: {$data['house']}){$data['rangeLabel']}:\n\n";
        $summary .= "POSITIVE: {$data['positiveTotal']} points from {$data['positiveCount']} entr" . ($data['positiveCount'] == 1 ? 'y' : 'ies') . "\n";
        $summary .= $data['positiveReasons'] !== '' ? $data['positiveReasons'] . "\n\n" : "(no positive entries)\n\n";
        $summary .= "NEGATIVE: {$data['negativeTotal']} points from {$data['negativeCount']} entr" . ($data['negativeCount'] == 1 ? 'y' : 'ies') . "\n";
        $summary .= $data['negativeReasons'] !== '' ? $data['negativeReasons'] . "\n\n" : "(no negative entries)\n\n";
        $summary .= "NET SCORE: {$data['net']}";

        return ['_exact_summary' => $summary];
    }

    protected function compareStudents(string $queryA, string $queryB, ?string $period, ?string $from, ?string $to): array
    {
        $a = $this->findStudent($queryA);
        $b = $this->findStudent($queryB);

        if (!$a || !$b) {
            $missing = !$a ? $queryA : $queryB;
            return ['_exact_summary' => "No student found for '{$missing}'."];
        }

        $da = $this->studentBehaviorData($a, $period, $from, $to);
        $db = $this->studentBehaviorData($b, $period, $from, $to);

        $summary  = "Comparison{$da['rangeLabel']}:\n\n";
        $summary .= "{$a->name} — Positive: {$da['positiveTotal']} ({$da['positiveCount']}), Negative: {$da['negativeTotal']} ({$da['negativeCount']}), Net: {$da['net']}\n";
        $summary .= ($da['positiveReasons'] !== '' ? $da['positiveReasons'] . "\n" : '');
        $summary .= ($da['negativeReasons'] !== '' ? $da['negativeReasons'] . "\n" : '');
        $summary .= "\n{$b->name} — Positive: {$db['positiveTotal']} ({$db['positiveCount']}), Negative: {$db['negativeTotal']} ({$db['negativeCount']}), Net: {$db['net']}\n";
        $summary .= ($db['positiveReasons'] !== '' ? $db['positiveReasons'] . "\n" : '');
        $summary .= ($db['negativeReasons'] !== '' ? $db['negativeReasons'] . "\n" : '');

        $summary .= "\nVERDICT: ";
        if ($da['net'] === $db['net']) {
            $summary .= "Both students have the same net score ({$da['net']}).";
        } else {
            $better = $da['net'] > $db['net'] ? $a->name : $b->name;
            $diff   = abs($da['net'] - $db['net']);
            $summary .= "{$better} has the better behaviour record, ahead by {$diff} net points.";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    protected function listStudentsInClass(string $className): array
    {
        $class = $this->findClassroom($className);
        if (!$class) {
            $available = Classroom::pluck('name')->implode(', ');
            return ['_exact_summary' => "Classroom '{$className}' not found. Available: {$available}"];
        }

        $students = User::where('role', 'student')->where('classroom_id', $class->id)->with('house')->orderBy('name')->get();
        $summary = "Classroom: {$class->name}, Total students: {$students->count()}\n";
        foreach ($students as $s) {
            $net = (int) $s->points()->sum('points');
            $house = $s->house->name ?? 'Unassigned';
            $summary .= "• {$s->name} (ID: {$s->id}, House: {$house}, Net points: {$net})\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    protected function listClassrooms(): array
    {
        $classrooms = Classroom::withCount(['students' => fn ($q) => $q->where('role', 'student')])->orderBy('name')->get();
        if ($classrooms->isEmpty()) {
            return ['_exact_summary' => 'No classrooms found.'];
        }
        $summary = "Classrooms:\n";
        foreach ($classrooms as $c) {
            $summary .= "• {$c->name} – {$c->students_count} student(s)\n";
        }
        return ['_exact_summary' => rtrim($summary)];
    }

    // ─── Houses ──────────────────────────────────────────────────

    protected function listHouses(): array
    {
        $houses = House::orderBy('name')->get();
        if ($houses->isEmpty()) {
            return ['_exact_summary' => 'No houses found.'];
        }
        $summary = "Houses:\n";
        foreach ($houses as $h) {
            $summary .= "• {$h->name} – Total points: {$h->total_points}\n";
        }
        return ['_exact_summary' => rtrim($summary)];
    }

    protected function getHouseSummary(?string $houseName, ?string $period, ?string $from, ?string $to): array
    {
        if (empty($houseName)) {
            return $this->rankHouses($period, $from, $to);
        }

        $house = $this->findHouse($houseName);
        if (!$house) {
            $available = House::pluck('name')->implode(', ');
            return ['_exact_summary' => "House '{$houseName}' not found. Available: {$available}"];
        }

        $data = $this->houseBehaviorData($house, $period, $from, $to);

        $summary  = "House: {$house->name}{$data['rangeLabel']}\n";
        $summary .= "Positive: {$data['positiveTotal']}, Negative: {$data['negativeTotal']}, Net: {$data['net']}\n";
        $summary .= $data['topStudent'] ? "Top student: {$data['topStudent']} ({$data['topStudentNet']} net points)" : 'No student points recorded yet.';

        return ['_exact_summary' => $summary];
    }

    protected function compareHouses(?string $houseA, ?string $houseB, ?string $period, ?string $from, ?string $to): array
    {
        if (empty($houseA) || empty($houseB)) {
            return $this->rankHouses($period, $from, $to);
        }

        $a = $this->findHouse($houseA);
        $b = $this->findHouse($houseB);
        if (!$a || !$b) {
            $missing = !$a ? $houseA : $houseB;
            return ['_exact_summary' => "House '{$missing}' not found."];
        }

        $da = $this->houseBehaviorData($a, $period, $from, $to);
        $db = $this->houseBehaviorData($b, $period, $from, $to);

        $summary  = "Comparison{$da['rangeLabel']}:\n";
        $summary .= "{$a->name} — Positive: {$da['positiveTotal']}, Negative: {$da['negativeTotal']}, Net: {$da['net']}\n";
        $summary .= "{$b->name} — Positive: {$db['positiveTotal']}, Negative: {$db['negativeTotal']}, Net: {$db['net']}\n\n";

        if ($da['net'] === $db['net']) {
            $summary .= "VERDICT: Both houses are tied at {$da['net']} net points.";
        } else {
            $better = $da['net'] > $db['net'] ? $a->name : $b->name;
            $diff   = abs($da['net'] - $db['net']);
            $summary .= "VERDICT: {$better} is ahead by {$diff} net points.";
        }

        return ['_exact_summary' => $summary];
    }

    protected function rankHouses(?string $period, ?string $from, ?string $to): array
    {
        $houses = House::orderBy('name')->get();
        if ($houses->isEmpty()) {
            return ['_exact_summary' => 'No houses found.'];
        }

        $ranked = $houses->map(function ($h) use ($period, $from, $to) {
            $data = $this->houseBehaviorData($h, $period, $from, $to);
            return ['name' => $h->name, 'net' => $data['net'], 'positive' => $data['positiveTotal'], 'negative' => $data['negativeTotal']];
        })->sortByDesc('net')->values();

        $rangeLabel = $this->rangeLabel($period, $from, $to);
        $summary = "House rankings{$rangeLabel}:\n";
        foreach ($ranked as $i => $h) {
            $summary .= ($i + 1) . ". {$h['name']} – Net: {$h['net']} (Positive: {$h['positive']}, Negative: {$h['negative']})\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    // ─── Rankings ────────────────────────────────────────────────

    protected function getRankedStudents(string $direction, int $limit, ?string $className, ?string $period, ?string $from, ?string $to): array
    {
        $limit = max(1, min($limit, 20));
        $range = $this->parsePeriodRange($period, $from, $to);

        $query = User::where('role', 'student')->with(['classroom', 'house']);
        if ($className) {
            $class = $this->findClassroom($className);
            if (!$class) {
                return ['_exact_summary' => "Classroom '{$className}' not found."];
            }
            $query->where('classroom_id', $class->id);
        }

        $students = $query->get()->map(function ($s) use ($range) {
            $pointsQuery = $s->points();
            if ($range) {
                $pointsQuery->whereBetween('created_at', $range);
            }
            $s->net_points = (int) $pointsQuery->sum('points');
            return $s;
        });

        $sorted = $direction === 'desc' ? $students->sortByDesc('net_points') : $students->sortBy('net_points');
        $sorted = $sorted->values()->take($limit);

        if ($sorted->isEmpty()) {
            return ['_exact_summary' => 'No students found for that filter.'];
        }

        $rangeLabel = $this->rangeLabel($period, $from, $to);
        $label = $direction === 'desc' ? 'Top students by net behaviour points' : 'Students needing the most attention (lowest net points)';
        $summary = "{$label}{$rangeLabel}:\n";
        foreach ($sorted as $i => $s) {
            $class = $s->classroom->name ?? 'Unassigned';
            $house = $s->house->name ?? 'Unassigned';
            $summary .= ($i + 1) . ". {$s->name} (Class: {$class}, House: {$house}) – Net: {$s->net_points}\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    protected function getRecentPoints(string $type, ?string $className, ?string $houseName, int $days, int $limit): array
    {
        $limit = max(1, min($limit, 50));
        $days  = max(1, $days);

        $query = Point::with(['student', 'house', 'teacher'])
            ->where('created_at', '>=', Carbon::now()->subDays($days))
            ->latest();

        if (in_array($type, ['positive', 'negative'])) {
            $query->where('type', $type);
        }
        if ($className) {
            $class = $this->findClassroom($className);
            if ($class) {
                $query->whereHas('student', fn ($q) => $q->where('classroom_id', $class->id));
            }
        }
        if ($houseName) {
            $house = $this->findHouse($houseName);
            if ($house) {
                $query->where(function ($q) use ($house) {
                    $q->where('house_id', $house->id)
                      ->orWhereHas('student', fn ($sq) => $sq->where('house_id', $house->id));
                });
            }
        }

        $points = $query->limit($limit)->get();
        if ($points->isEmpty()) {
            return ['_exact_summary' => "No point entries found in the last {$days} day(s) for that filter."];
        }

        $summary = "Recent point entries (last {$days} day(s)):\n";
        foreach ($points as $p) {
            $target = $p->student->name ?? ($p->house->name ?? 'Unknown') . ' (house)';
            $teacher = $p->teacher->name ?? 'Unknown';
            $reason = $p->reason ?: 'No reason given';
            $summary .= "• {$p->created_at->format('Y-m-d')} – {$target}: {$p->points} pts ({$p->type}) by {$teacher} – \"{$reason}\"\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    protected function comparePeriods(string $query, string $fromA, string $toA, string $fromB, string $toB): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['_exact_summary' => 'Please specify which student or house to compare.'];
        }

        $student = $this->findStudent($query);
        $house   = $student ? null : $this->findHouse($query);

        if (!$student && !$house) {
            return ['_exact_summary' => "No student or house found for '{$query}'."];
        }

        $rangeA = [Carbon::parse($fromA)->startOfDay(), Carbon::parse($toA)->endOfDay()];
        $rangeB = [Carbon::parse($fromB)->startOfDay(), Carbon::parse($toB)->endOfDay()];

        if ($student) {
            $a = $this->pointsTotals($student->points()->whereBetween('created_at', $rangeA));
            $b = $this->pointsTotals($student->points()->whereBetween('created_at', $rangeB));
            $name = $student->name;
        } else {
            $a = $this->houseBehaviorData($house, null, $fromA, $toA);
            $b = $this->houseBehaviorData($house, null, $fromB, $toB);
            $name = $house->name;
        }

        $summary  = "Period comparison for {$name}:\n";
        $summary .= "Period A ({$fromA} to {$toA}) — Positive: {$a['positiveTotal']}, Negative: {$a['negativeTotal']}, Net: {$a['net']}\n";
        $summary .= "Period B ({$fromB} to {$toB}) — Positive: {$b['positiveTotal']}, Negative: {$b['negativeTotal']}, Net: {$b['net']}\n\n";

        $delta = $b['net'] - $a['net'];
        if ($delta === 0) {
            $summary .= "TREND: No change in net score between the two periods.";
        } else {
            $direction = $delta > 0 ? 'improved' : 'declined';
            $summary .= "TREND: Net score {$direction} by " . abs($delta) . " points from Period A to Period B.";
        }

        return ['_exact_summary' => $summary];
    }

    protected function getReports(string $period, int $limit): array
    {
        $limit = max(1, min($limit, 50));
        $query = Report::with(['user', 'house'])->latest();
        if (in_array($period, ['weekly', 'monthly'])) {
            $query->where('period', $period);
        }

        $reports = $query->limit($limit)->get();
        if ($reports->isEmpty()) {
            return ['_exact_summary' => 'No report snapshots found.'];
        }

        $summary = "Report snapshots:\n";
        foreach ($reports as $r) {
            $best = $r->user->name ?? '—';
            $bestHouse = $r->house->name ?? '—';
            $summary .= "• {$r->created_at->format('Y-m-d')} ({$r->period}) – Best student: {$best}, Best house: {$bestHouse}, Total points: {$r->total_points}\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    // ─── Generic data fetch ─────────────────────────────────────

    protected function fetchData(string $model, ?array $columns = null, ?array $filters = null, int $limit = 20): array
    {
        $allowedModels = ['User', 'Point', 'House', 'Classroom', 'Report'];

        $modelClass = 'App\\Models\\' . $model;
        if (!class_exists($modelClass) || !in_array($model, $allowedModels)) {
            return ['_exact_summary' => "Model '{$model}' is not allowed or does not exist."];
        }

        $query = $modelClass::query();
        if ($filters && is_array($filters)) {
            foreach ($filters as $key => $value) {
                $query->where($key, $value);
            }
        }
        if ($columns && is_array($columns)) {
            $query->select($columns);
        }
        $records = $query->limit($limit)->get();

        if ($records->isEmpty()) {
            return ['_exact_summary' => "No records found for model '{$model}' with the given filters."];
        }

        $summary = "Found " . $records->count() . " record(s) from {$model}:\n";
        foreach ($records as $record) {
            $fields = $record->toArray();
            unset($fields['created_at'], $fields['updated_at'], $fields['password'], $fields['remember_token']);
            $line = [];
            foreach ($fields as $key => $value) {
                if (is_scalar($value) || is_null($value)) {
                    $line[] = "{$key}: " . ($value ?? 'null');
                }
            }
            $summary .= "• " . implode(', ', $line) . "\n";
        }

        return ['_exact_summary' => rtrim($summary)];
    }

    // ─────────────────────────────────────────────────────────────
    // DeepSeek API call
    // ─────────────────────────────────────────────────────────────

    protected function callApi(array $messages, ?array $functions = null): array
    {
        $payload = [
            'model'       => $this->model,
            'messages'    => $messages,
            'temperature' => 0.0,
            'top_p'       => 0.1,
            'max_tokens'  => 1024,
        ];

        if ($functions) {
            $payload['tools'] = array_map(fn ($f) => ['type' => 'function', 'function' => $f], $functions);
            $payload['tool_choice'] = 'auto';
        }

        $response = Http::withToken($this->apiKey)
            ->timeout(90)
            ->post($this->baseUrl, $payload);

        if (!$response->successful()) {
            Log::error('[SPM AI] DeepSeek error', ['status' => $response->status(), 'body' => $response->body()]);
            throw new \RuntimeException('AI service error (HTTP ' . $response->status() . '): ' . $response->body());
        }

        return $response->json();
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────

    protected function findStudent(string $query): ?User
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        return User::where('role', 'student')
            ->where(function ($q) use ($query) {
                $q->where('id', is_numeric($query) ? (int) $query : 0)
                  ->orWhere('name', 'like', "%{$query}%")
                  ->orWhere('email', $query);
            })
            ->with(['classroom', 'house'])
            ->first();
    }

    protected function findHouse(string $name): ?House
    {
        return House::where('name', $name)->first()
            ?? House::where('name', 'like', "%{$name}%")->first();
    }

    protected function findClassroom(string $name): ?Classroom
    {
        return Classroom::where('name', $name)->first()
            ?? Classroom::where('name', 'like', "%{$name}%")->first();
    }

    /**
     * Parse a period shorthand or explicit from/to into a [start, end] Carbon range.
     */
    protected function parsePeriodRange(?string $period, ?string $from, ?string $to): ?array
    {
        if ($period === 'week') {
            return [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()];
        }
        if ($period === 'month') {
            return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
        }
        if ($period === 'year') {
            return [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()];
        }
        if ($from && $to) {
            return [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()];
        }
        return null;
    }

    protected function rangeLabel(?string $period, ?string $from, ?string $to): string
    {
        if ($period) {
            return " (this {$period})";
        }
        if ($from && $to) {
            return " ({$from} to {$to})";
        }
        return ' (all time)';
    }

    /**
     * Positive/negative/net totals for a points query builder.
     */
    protected function pointsTotals($pointsQuery): array
    {
        $positiveTotal = (int) (clone $pointsQuery)->where('type', 'positive')->sum('points');
        $negativeTotal = abs((int) (clone $pointsQuery)->where('type', 'negative')->sum('points'));

        return [
            'positiveTotal' => $positiveTotal,
            'negativeTotal' => $negativeTotal,
            'net'           => $positiveTotal - $negativeTotal,
        ];
    }

    /**
     * Full itemized behaviour data for one student.
     */
    protected function studentBehaviorData(User $student, ?string $period, ?string $from, ?string $to): array
    {
        $range = $this->parsePeriodRange($period, $from, $to);

        $pointsQuery = $student->points();
        if ($range) {
            $pointsQuery->whereBetween('created_at', $range);
        }
        $points = $pointsQuery->with('teacher')->latest()->get();

        $positive = $points->where('type', 'positive');
        $negative = $points->where('type', 'negative');

        $positiveReasons = $positive->map(function ($p) {
            $reason = $p->reason ?: 'No reason given';
            $teacher = $p->teacher->name ?? 'Unknown';
            return "  + {$p->created_at->format('Y-m-d')} ({$p->points} pts, by {$teacher}): {$reason}";
        })->implode("\n");

        $negativeReasons = $negative->map(function ($p) {
            $reason = $p->reason ?: 'No reason given';
            $teacher = $p->teacher->name ?? 'Unknown';
            return "  - {$p->created_at->format('Y-m-d')} ({$p->points} pts, by {$teacher}): {$reason}";
        })->implode("\n");

        $positiveTotal = (int) $positive->sum('points');
        $negativeTotal = abs((int) $negative->sum('points'));

        return [
            'class'            => $student->classroom->name ?? 'Unassigned',
            'house'            => $student->house->name ?? 'Unassigned',
            'positiveTotal'    => $positiveTotal,
            'positiveCount'    => $positive->count(),
            'positiveReasons'  => $positiveReasons,
            'negativeTotal'    => $negativeTotal,
            'negativeCount'    => $negative->count(),
            'negativeReasons'  => $negativeReasons,
            'net'              => $positiveTotal - $negativeTotal,
            'rangeLabel'       => $this->rangeLabel($period, $from, $to),
        ];
    }

    /**
     * Positive/negative/net totals for a house (student points + direct house points).
     */
    protected function houseBehaviorData(House $house, ?string $period, ?string $from, ?string $to): array
    {
        $range = $this->parsePeriodRange($period, $from, $to);

        $studentPositive = DB::table('points')
            ->join('users', 'points.user_id', '=', 'users.id')
            ->where('users.house_id', $house->id)
            ->where('points.type', 'positive')
            ->when($range, fn ($q) => $q->whereBetween('points.created_at', $range))
            ->sum('points.points');

        $studentNegative = DB::table('points')
            ->join('users', 'points.user_id', '=', 'users.id')
            ->where('users.house_id', $house->id)
            ->where('points.type', 'negative')
            ->when($range, fn ($q) => $q->whereBetween('points.created_at', $range))
            ->sum('points.points');

        $directPositive = DB::table('points')
            ->where('house_id', $house->id)
            ->whereNull('user_id')
            ->where('type', 'positive')
            ->when($range, fn ($q) => $q->whereBetween('created_at', $range))
            ->sum('points');

        $directNegative = DB::table('points')
            ->where('house_id', $house->id)
            ->whereNull('user_id')
            ->where('type', 'negative')
            ->when($range, fn ($q) => $q->whereBetween('created_at', $range))
            ->sum('points');

        $positiveTotal = (int) ($studentPositive + $directPositive);
        $negativeTotal = abs((int) ($studentNegative + $directNegative));

        $topStudentQuery = User::where('role', 'student')->where('house_id', $house->id);
        $topStudent = $topStudentQuery->get()->map(function ($s) use ($range) {
            $pq = $s->points();
            if ($range) {
                $pq->whereBetween('created_at', $range);
            }
            $s->net_points = (int) $pq->sum('points');
            return $s;
        })->sortByDesc('net_points')->first();

        return [
            'positiveTotal'  => $positiveTotal,
            'negativeTotal'  => $negativeTotal,
            'net'            => $positiveTotal - $negativeTotal,
            'topStudent'     => $topStudent->name ?? null,
            'topStudentNet'  => $topStudent->net_points ?? 0,
            'rangeLabel'     => $this->rangeLabel($period, $from, $to),
        ];
    }

    protected function friendlyError(string $detail): string
    {
        return "⚠️ Chani Technologies AI ran into a problem fetching that data.\n\n"
             . "Try asking:\n"
             . "• \"What is [student name]'s behaviour status?\"\n"
             . "• \"Compare [student A] and [student B]\"\n"
             . "• \"Rank the houses\"\n"
             . "• \"Who has the most negative points this week?\"\n\n"
             . "Technical: {$detail}";
    }
}
