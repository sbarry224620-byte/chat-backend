<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MessageController extends Controller
{
    // Envoyer un message
    public function sendMessage(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required',
            'content' => 'required',
        ]);

        $message = Message::create([
            'sender_id' => Auth::id(),
            'receiver_id' => $request->receiver_id,
            'content' => $request->content,
        ]);

        // Déclenche l'événement WebSocket Reverb pour le temps réel
        broadcast(new MessageSent($message))->toOthers();

        return response()->json($message, 201);
    }

    // Lire les messages entre deux personnes
    public function getMessages($userId)
    {
        $myId = Auth::id();

        $messages = Message::where(function($query) use ($myId, $userId) {
            $query->where('sender_id', $myId)->where('receiver_id', $userId);
        })->orWhere(function($query) use ($myId, $userId) {
            $query->where('sender_id', $userId)->where('receiver_id', $myId);
        })->orderBy('created_at', 'asc')->get();

        // On ajoute l'heure formatée à chaque message
        return $messages->map(function ($msg) {
            $msg->time = $msg->created_at->format('H:i');
            return $msg;
        });
    }
}