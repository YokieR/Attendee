<?php

namespace App\Http\Controllers;

use App\Services\AI\AIAssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AIAssistantController extends Controller
{
    protected AIAssistantService $aiService;

    public function __construct(AIAssistantService $aiService)
    {
        $this->aiService = $aiService;
    }

    public function ask(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:1000'
        ]);

        $user = $request->user();
        $response = $this->aiService->askQuestion($user, $request->question);

        return response()->json($response);
    }

    public function getHistory(Request $request)
    {
        $user = $request->user();
        $logs = DB::table('ai_interaction_logs')
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        return response()->json($logs);
    }
}
