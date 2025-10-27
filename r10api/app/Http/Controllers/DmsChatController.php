<?php

namespace App\Http\Controllers;

use App\DMS\ChatMessage;
use App\DMS\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Events\NewChatMessage;
use Illuminate\Support\Facades\Log;

class DmsChatController extends Controller
{
    public function getUsers()
    {
        try {
            Log::info('Getting users for chat. Auth ID: ' . Auth::id());
            
            $users = Users::where('user_id', '!=', Auth::id())
                ->select('user_id', 'name', 'user_dept')
                ->orderBy('name')
                ->get();
                
            Log::info('Retrieved users:', ['count' => $users->count(), 'users' => $users]);
            
            if ($users->isEmpty()) {
                Log::warning('No users found except current user');
                return response()->json([], 200);
            }
            
            return response()->json($users);
        } catch (\Exception $e) {
            Log::error('Error getting users: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json(['error' => 'Failed to load users'], 500);
        }
    }

    public function getMessages($userId)
    {
        $messages = ChatMessage::where(function($query) use ($userId) {
            $query->where('sender_id', Auth::id())
                  ->where('receiver_id', $userId);
        })->orWhere(function($query) use ($userId) {
            $query->where('sender_id', $userId)
                  ->where('receiver_id', Auth::id());
        })
        ->with(['sender:user_id,name,user_dept', 'receiver:user_id,name,user_dept'])
        ->orderBy('created_at', 'asc')
        ->get();

        return response()->json($messages);
    }

    public function sendMessage(Request $request)
    {
        try {
            $request->validate([
                'receiver_id' => 'required',
                'message' => 'required|string'
            ]);

            Log::info('Sending message:', $request->all());

            $message = ChatMessage::create([
                'sender_id' => auth()->id(),
                'receiver_id' => $request->receiver_id,
                'message' => $request->message,
                'is_read' => false
            ]);

            // Eager load relationships immediately after creation
            $message = $message->fresh(['sender:user_id,name,user_dept', 'receiver:user_id,name,user_dept']);
            
            // Broadcast the new message immediately
            broadcast(new NewChatMessage($message))->toOthers();

            return response()->json($message);
        } catch (\Exception $e) {
            Log::error('Error sending message: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to send message'], 500);
        }
    }

    public function markAsRead($userId)
    {
        ChatMessage::where('sender_id', $userId)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function getUnreadCount()
    {
        $count = ChatMessage::where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }
}
    