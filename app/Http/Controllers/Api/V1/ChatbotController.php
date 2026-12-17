<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Traits\ApiResponseTrait;
use App\Models\ChatbotMessage;
use App\Models\Grade;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    use ApiResponseTrait;

    public function chat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'conversation_id' => ['nullable', 'string', 'max:100'],
        ]);

        $message = $validated['message'];
        $normalizedMessage = strtolower(trim($message));
        $conversationId = $validated['conversation_id'] ?? (string) Str::uuid();
        $record = ChatbotMessage::create([
            'user_id' => $request->user()->id,
            'role' => 'user',
            'content' => $message,
            'message' => $message,
            'response' => $this->getRuleBasedResponse($normalizedMessage),
            'conversation_id' => $conversationId,
            'tokens_used' => null,
        ]);

        return $this->successResponse([
            'id' => $record->id,
            'conversation_id' => $conversationId,
            'user_message' => $message,
            'bot_response' => $record->response,
            'bot_name' => 'Campus',
            'response_at' => $record->created_at->toDateTimeString(),
            'powered_by' => 'Rule-based (AI upgrade in Module 16)',
            'suggestions' => $this->getSuggestions($normalizedMessage),
        ], 'Response generated.');
    }

    public function history(Request $request): JsonResponse
    {
        $messages = ChatbotMessage::where('user_id', $request->user()->id)
            ->whereNotNull('message')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return $this->successResponse($messages, 'Chat history retrieved.');
    }

    public function index(Request $request): JsonResponse
    {
        $messages = ChatbotMessage::where('user_id', $request->user()->id)
            ->orderBy('created_at')
            ->get();

        return $this->successResponse($messages, 'Chat history retrieved successfully.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $userId = $request->user()->id;

        $userMessage = ChatbotMessage::create([
            'user_id' => $userId,
            'role' => 'user',
            'content' => trim($validated['message']),
        ]);

        $assistantReply = ChatbotMessage::create([
            'user_id' => $userId,
            'role' => 'assistant',
            'content' => $this->generateAssistantResponse($validated['message'], $userId),
        ]);

        return $this->successResponse([
            'user_message' => $userMessage,
            'assistant_message' => $assistantReply,
        ], 'Chatbot response generated successfully.', 201);
    }

    protected function generateAssistantResponse(string $message, int $userId): string
    {
        $normalized = strtolower($message);

        if (str_contains($normalized, 'schedule')) {
            $schedule = Schedule::where('user_id', $userId)->orderBy('day')->limit(3)->get();

            if ($schedule->isNotEmpty()) {
                return 'Your schedule includes: ' . $schedule->map(function ($entry) {
                    return $entry->day . ' ' . $entry->time_start . '-' . $entry->time_end . ' ' . $entry->subject_code;
                })->implode('; ') . '.';
            }

            return 'I could not find any schedule entries for your account yet.';
        }

        if (str_contains($normalized, 'grade') || str_contains($normalized, 'grades') || str_contains($normalized, 'score')) {
            $grades = Grade::where('user_id', $userId)->orderBy('subject_code')->get();

            if ($grades->isNotEmpty()) {
                return 'Your recent grades: ' . $grades->map(function ($grade) {
                    return $grade->subject_code . ': ' . $grade->final_grade;
                })->implode(', ') . '.';
            }

            return 'I do not have any grade records for your account yet.';
        }

        return 'I can help with your schedule, grades, events, and announcements. Ask me about a specific class or campus update.';
    }

    private function getRuleBasedResponse(string $message): string
    {
        $rules = [
            [['enroll', 'enrollment'], 'Enrollment for 1st Semester is open. Deadline: August 30. Visit portal.university.edu.'],
            [['schedule', 'class', 'room'], 'View your class schedule in the Schedule tab of CampusConnect.'],
            [['event', 'activity'], 'Upcoming events are in the Events section. RSVP directly from the app!'],
            [['scholarship', 'financial aid'], 'Scholarship applications open until September 15. Submit to OSS Building B.'],
            [['library', 'book'], 'Library: M-F 7AM-9PM, Sat 8AM-5PM. Borrow up to 3 books for 7 days.'],
            [['wifi', 'internet'], 'Campus WiFi: UNIV-Student. IT Help Desk: Building C Room 101.'],
            [['grade', 'gpa'], 'Grades in Student Portal. Midterm grades released 2 weeks after exams.'],
            [['hello', 'hi', 'hey'], 'Hello! I am Campus. Ask me about enrollment, schedules, events, scholarships, library, WiFi, or grades!'],
        ];

        foreach ($rules as [$keywords, $response]) {
            foreach ($keywords as $keyword) {
                if (str_contains($message, $keyword)) {
                    return $response;
                }
            }
        }

        return 'I did not understand that. Ask me about enrollment, schedules, events, scholarships, library, WiFi, or grades.';
    }

    private function getSuggestions(string $message): array
    {
        if (str_contains($message, 'enroll')) {
            return ['Enrollment requirements?', 'Where is the Registrars Office?'];
        }

        if (str_contains($message, 'event')) {
            return ['How do I RSVP?', 'What events are this month?'];
        }

        return ['What events are happening?', 'When is enrollment?', 'How do I connect to WiFi?'];
    }
}
