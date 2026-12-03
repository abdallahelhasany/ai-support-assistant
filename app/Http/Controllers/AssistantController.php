<?php

namespace App\Http\Controllers;

use App\Actions\AnswerQuestion;
use App\Contracts\ChatDriver;
use App\Exceptions\DriverException;
use App\Http\Requests\AskQuestionRequest;
use App\Models\ChatSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AssistantController extends Controller
{
    private const SESSION_KEY = 'chat_session_uuid';

    public function show(Request $request, ChatDriver $chat): View
    {
        $session = ChatSession::where('uuid', $request->session()->get(self::SESSION_KEY))->first();
        $messages = $session
            ? $session->messages()->with(['citations.article', 'ticket'])->get()
            : collect();

        return view('assistant.index', [
            'messages' => $messages,
            'driverLabel' => $chat->label(),
            'threshold' => (int) round(config('assistant.confidence_threshold') * 100),
        ]);
    }

    public function ask(AskQuestionRequest $request, AnswerQuestion $answer): RedirectResponse
    {
        $session = $this->currentSession($request);

        try {
            $answer->handle($session, $request->validated('question'));
        } catch (DriverException $e) {
            Log::warning('Assistant model call failed: '.$e->getMessage());

            return back()->withInput()->withErrors([
                'question' => 'The assistant could not reach its model just now. Nothing was recorded, please try again in a moment.',
            ]);
        }

        return redirect()->route('assistant');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('assistant');
    }

    private function currentSession(Request $request): ChatSession
    {
        $uuid = $request->session()->get(self::SESSION_KEY);
        $session = $uuid ? ChatSession::where('uuid', $uuid)->first() : null;

        if (! $session) {
            $session = ChatSession::create(['uuid' => (string) Str::uuid()]);
            $request->session()->put(self::SESSION_KEY, $session->uuid);
        }

        return $session;
    }
}
