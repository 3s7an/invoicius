<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ChatDecisionsRequest;
use App\Http\Requests\ChatMessageRequest;
use App\Services\ChatService;
use Generator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chat,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->chat->state($request->user()))->header('Cache-Control', 'no-store');
    }

    public function message(ChatMessageRequest $request): StreamedResponse
    {
        return $this->stream($this->chat->ask(
            $request->user(),
            $request->validated('conversation_id'),
            $request->validated('message'),
        ));
    }

    public function decide(ChatDecisionsRequest $request, string $conversation): StreamedResponse
    {
        return $this->stream($this->chat->decide($request->user(), $conversation, $request->answers(), $request->versions()));
    }

    public function stop(Request $request): Response
    {
        $this->chat->stop($request->user());

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $this->chat->startOver($request->user());

        return response()->noContent();
    }

    /**
     * Laravel's eventStream() stops when the browser goes away. Here the answer has to finish, so that it is saved.
     *
     * @param Generator<int, array<string, mixed>> $events
     */
    private function stream(Generator $events): StreamedResponse
    {
        return new StreamedResponse(function () use ($events): void {
            ignore_user_abort(true);
            set_time_limit(0);

            foreach ($events as $event) {
                $this->send((string) json_encode($event, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION));
            }

            $this->send('</stream>');
        }, headers: [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function send(string $data): void
    {
        if (connection_aborted() !== 0) {
            return;
        }

        echo "data: {$data}\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
