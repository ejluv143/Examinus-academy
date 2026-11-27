<?php

namespace App\Http\Controllers;

use App\Services\ChatService;
use Illuminate\Http\Request;

/** The chat page. Its data comes through the GraphQL API (see graphql/schema.graphql). */
class ChatController extends Controller
{
    public function index(Request $request, ChatService $chat)
    {
        abort_unless($chat->canChat($request->user()), 403);

        return view('chat.index', ['open' => $request->integer('c') ?: null, 'me' => (string) $request->user()->id]);
    }
}
