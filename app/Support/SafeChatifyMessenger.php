<?php

namespace App\Support;

use Chatify\ChatifyMessenger;
use Illuminate\Support\Facades\Log;

/**
 * Realtime push is best-effort: the message is already saved, so a Pusher outage
 * (or missing Pusher keys) must not turn a chat action into a 500.
 */
class SafeChatifyMessenger extends ChatifyMessenger
{
    public function push($channel, $event, $data)
    {
        try {
            return parent::push($channel, $event, $data);
        } catch (\Throwable $e) {
            Log::warning('Chatify realtime push failed', ['channel' => $channel, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
