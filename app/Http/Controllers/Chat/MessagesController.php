<?php

namespace App\Http\Controllers\Chat;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Response;
use App\Models\User;
use App\Models\ChMessage as Message;
use App\Models\ChFavorite as Favorite;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Project;
use Chatify\Facades\ChatifyMessenger as Chatify;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request as FacadesRequest;
use Illuminate\Support\Str;

class MessagesController extends Controller
{
    protected $perPage = 30;

    /**
     * Authenticate the connection for pusher
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function pusherAuth(Request $request)
    {
        $channel = (string) $request['channel_name'];

        // Channel sinyal (typing/seen) tidak memuat isi pesan; Chatify hanya mengizinkan channel milik sendiri.
        if (preg_match('/^private-chatify-signal\.\d+$/D', $channel)) {
            return Chatify::getFacadeRoot()->pusher->socket_auth($channel, (string) $request['socket_id']);
        }

        abort_unless(
            $channel === 'private-chatify.' . Auth::id() || $channel === 'presence-activeStatus',
            403
        );

        return Chatify::pusherAuth(
            $request->user(),
            Auth::user(),
            $request['channel_name'],
            $request['socket_id']
        );
    }

    /**
     * Get or create conversation between two users
     */
    protected function getOrCreateConversation($userId1, $userId2, $projectId = null)
    {
        // Find existing conversation between these two users
        $conversation = Conversation::whereHas('participants', function ($query) use ($userId1) {
                $query->where('user_id', $userId1);
            })
            ->whereHas('participants', function ($query) use ($userId2) {
                $query->where('user_id', $userId2);
            })
            ->whereDoesntHave('participants', function ($query) use ($userId1, $userId2) {
                $query->whereNotIn('user_id', [$userId1, $userId2]);
            })
            ->first();

        if (!$conversation) {
            // Determine conversation type based on user roles
            $user1 = User::find($userId1);
            $user2 = User::find($userId2);
            
            // Validate both users exist
            if (!$user1 || !$user2) {
                return null;
            }
            
            $type = 'private'; // default
            if (($user1->role === 'consumer' && $user2->role === 'developer') ||
                ($user1->role === 'developer' && $user2->role === 'consumer')) {
                $type = 'project';
            }

            // Create new conversation
            $conversation = Conversation::create([
                'type' => $type,
                'project_id' => $projectId,
                'title' => 'New conversation',
                'is_active' => true,
                'last_message_at' => now(),
            ]);

            // Add participants
            $conversation->participants()->attach($userId1, [
                'role' => 'participant',
                'joined_at' => now(),
                'is_active' => true,
            ]);

            $conversation->participants()->attach($userId2, [
                'role' => 'participant',
                'joined_at' => now(),
                'is_active' => true,
            ]);
        }

        return $conversation;
    }

    /**
     * Returning the view of the app with the required data.
     *
     * @param int $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index($id = null)
    {
        $messenger_color = Auth::user()->messenger_color;
        
        // Get or create conversation
        $conversation = null;
        $currentProject = null;
        $userProjects = collect();
        
        if ($id) {
            // Validate that the user exists before creating conversation
            $targetUser = User::find($id);
            if (!$targetUser) {
                abort(404, 'User not found');
            }
            
            $conversation = $this->getOrCreateConversation(Auth::id(), $id);
            
            if (!$conversation) {
                abort(404, 'Unable to create or find conversation');
            }
            
            // Get current project from conversation
            if ($conversation->project_id) {
                $currentProject = Project::find($conversation->project_id);
            }
            
            // Get all user's projects if consumer
            if (Auth::user()->role === 'consumer') {
                $userProjects = Project::where('consumer_id', Auth::id())
                    ->orderBy('created_at', 'desc')
                    ->get();
            }
        }
        
        return view('Chatify::pages.app', [
            'id' => $id ?? 0,
            'messengerColor' => $messenger_color ? $messenger_color : Chatify::getFallbackColor(),
            'dark_mode' => Auth::user()->dark_mode < 1 ? 'light' : 'dark',
            'conversation' => $conversation,
            'currentProject' => $currentProject,
            'userProjects' => $userProjects,
        ]);
    }


    /**
     * Fetch data (user, favorite.. etc).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function idFetchData(Request $request)
    {
        $favorite = Chatify::inFavorite($request['id']);
        $fetch = User::where('id', $request['id'])->first();
        return Response::json([
            'favorite' => $favorite,
            'fetch' => $fetch?->only(['id', 'name']),
            'user_avatar' => $fetch?->avatarUrl(),
        ]);
    }

    /**
     * This method to make a links for the attachments
     * to be downloadable.
     *
     * @param string $fileName
     * @return \Symfony\Component\HttpFoundation\StreamedResponse|void
     */
    public function download($fileName)
    {
        $filePath = config('chatify.attachments.folder') . '/' . $fileName;
        if (Chatify::storage()->exists($filePath)) {
            return Chatify::storage()->download($filePath);
        }
        return abort(404, "Sorry, File does not exist in our server or may have been deleted!");
    }

    /**
     * Send a message to database
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function send(Request $request)
    {
        // default variables
        $error = (object)[
            'status' => 0,
            'message' => null
        ];
        $attachment = null;
        $attachment_title = null;

        // if there is attachment [file]
        if ($request->hasFile('file')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();
            $allowed_files  = Chatify::getAllowedFiles();
            $allowed        = array_merge($allowed_images, $allowed_files);

            $file = $request->file('file');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed)) {
                    // get attachment name
                    $attachment_title = $file->getClientOriginalName();
                    // upload attachment and store the new name
                    $attachment = Str::uuid() . "." . $file->extension();
                    $file->storeAs(config('chatify.attachments.folder'), $attachment, config('chatify.storage_disk_name'));
                } else {
                    $error->status = 1;
                    $error->message = "File extension not allowed!";
                }
            } else {
                $error->status = 1;
                $error->message = "File size you are trying to upload is too large!";
            }
        }

        if (!$error->status && !User::whereKey($request['id'])->exists()) {
            $error->status = 1;
            $error->message = "Recipient not found!";
        }

        if (!$error->status) {
            // Check or create conversation between from_id and to_id
            $fromId = Auth::user()->id;
            $toId = $request['id'];
            
            $conversation = $this->getOrCreateConversation($fromId, $toId);

            // Send to DB
            $message = Chatify::newMessage([
                'from_id' => $fromId,
                'to_id' => $toId,
                'body' => htmlentities(trim($request['message']), ENT_QUOTES, 'UTF-8'),
                'attachment' => ($attachment) ? json_encode((object)[
                    'new_name' => $attachment,
                    'old_name' => htmlentities(trim($attachment_title), ENT_QUOTES, 'UTF-8'),
                ]) : null,
            ]);

            // 1. Parse pesan standar
            $messageData = Chatify::parseMessage($message);

            // 2. INJEKSI MANUAL: Metadata (biasanya null untuk chat biasa, tapi konsisten)
            $meta = $message->metadata;
            $messageData['metadata'] = is_string($meta) ? json_decode($meta, true) : $meta;

            // 3. INJEKSI: project_agreement_id dari database
            $messageData['project_agreement_id'] = $message->project_agreement_id;

            // 4. Push ke Pusher (Realtime)
            if (Auth::user()->id != $request['id']) {
                Chatify::push("private-chatify." . $request['id'], 'messaging', [
                    'from_id' => Auth::user()->id,
                    'to_id' => $request['id'],
                    'message' => Chatify::messageCard($messageData, true)
                ]);
            }

            // 5. Auto-reply if user sends message to admin
            $recipientUser = User::find($toId);
            if ($recipientUser && $recipientUser->isAdmin()) {
                // Create auto-reply message with complaint button
                $autoReplyMetadata = [
                    'type' => 'complaint_button',
                    'button_text' => 'Buat Pengaduan',
                ];

                $autoReplyMessage = Chatify::newMessage([
                    'from_id' => $toId, // from admin
                    'to_id' => $fromId, // to user
                    'body' => htmlentities('Terima kasih telah menghubungi admin. Silakan klik tombol di bawah untuk membuat pengaduan resmi.', ENT_QUOTES, 'UTF-8'),
                    'attachment' => null,
                ]);

                // Update with metadata
                $autoReplyMessage->update([
                    'metadata' => json_encode($autoReplyMetadata)
                ]);

                // Parse auto-reply message
                $autoReplyData = Chatify::parseMessage($autoReplyMessage);
                $autoReplyData['metadata'] = $autoReplyMetadata;
                $autoReplyData['project_agreement_id'] = $autoReplyMessage->project_agreement_id;

                // Push auto-reply to user
                Chatify::push("private-chatify." . $fromId, 'messaging', [
                    'from_id' => $toId,
                    'to_id' => $fromId,
                    'message' => Chatify::messageCard($autoReplyData, true)
                ]);
            }
        }

        // send the response
        return Response::json([
            'status' => '200',
            'error' => $error,
            'message' => Chatify::messageCard(@$messageData),
            'tempID' => $request['temporaryMsgId'],
        ]);
    }

    /**
     * fetch [user/group] messages from database
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function fetch(Request $request)
    {
        $query = Chatify::fetchMessagesQuery($request['id'])->latest();
        $messages = $query->paginate($request->per_page ?? 30);
        $totalMessages = $messages->total();
        $lastPage = $messages->lastPage();

        $response = [
            'total' => $totalMessages,
            'last_page' => $lastPage,
            'last_message_id' => collect($messages->items())->last()->id ?? null,
            'messages' => '',
        ];

        if ($totalMessages < 1) {
            $response['messages'] = '<p class="message-hint center-el"><span>Say \'hi\' and start messaging</span></p>';
            return Response::json($response);
        }

        if (count($messages->items()) < 1) {
            $response['messages'] = '';
            return Response::json($response);
        }

        $allMessages = null;

        foreach ($messages->reverse() as $message) {
            // 1. Parse pesan standar (Return Array)
            $msgData = Chatify::parseMessage($message);

            // 2. INJEKSI PENTING: Metadata dari database ke dalam array view
            $meta = $message->metadata;
            $msgData['metadata'] = is_string($meta) ? json_decode($meta, true) : $meta;

            // 3. INJEKSI: project_agreement_id dari database
            $msgData['project_agreement_id'] = $message->project_agreement_id;

            // 4. Render Card
            $allMessages .= Chatify::messageCard($msgData);
        }

        $response['messages'] = $allMessages;
        return Response::json($response);
    }

    /**
     * Make messages as seen
     *
     * @param Request $request
     * @return JsonResponse|void
     */
    public function seen(Request $request)
    {
        // make as seen
        $seen = Chatify::makeSeen($request['id']);
        // send the response
        return Response::json([
            'status' => $seen,
        ], 200);
    }

    /**
     * Get contacts list
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getContacts(Request $request)
    {
        // get all users that received/sent message from/to [Auth user]
        $users = Message::join('users',  function ($join) {
            $join->on('ch_messages.from_id', '=', 'users.id')
                ->orOn('ch_messages.to_id', '=', 'users.id');
        })
            ->where(function ($q) {
                $q->where('ch_messages.from_id', Auth::user()->id)
                    ->orWhere('ch_messages.to_id', Auth::user()->id);
            })
            ->where('users.id', '!=', Auth::user()->id)
            ->select('users.*', DB::raw('MAX(ch_messages.created_at) max_created_at'))
            ->orderBy('max_created_at', 'desc')
            ->groupBy('users.id')
            ->paginate($request->per_page ?? $this->perPage);

        $usersList = $users->items();

        if (count($usersList) > 0) {
            $contacts = '';
            foreach ($usersList as $user) {
                $contacts .= Chatify::getContactItem($user);
            }
        } else {
            $contacts = '<p class="message-hint center-el"><span>Your contact list is empty</span></p>';
        }

        return Response::json([
            'contacts' => $contacts,
            'total' => $users->total() ?? 0,
            'last_page' => $users->lastPage() ?? 1,
        ], 200);
    }

    /**
     * Update user's list item data
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function updateContactItem(Request $request)
    {
        // Get user data
        $user = User::where('id', $request['user_id'])->first();
        if (!$user) {
            return Response::json([
                'message' => 'User not found!',
            ], 401);
        }
        $contactItem = Chatify::getContactItem($user);

        // send the response
        return Response::json([
            'contactItem' => $contactItem,
        ], 200);
    }

    /**
     * Put a user in the favorites list
     *
     * @param Request $request
     * @return JsonResponse|void
     */
    public function favorite(Request $request)
    {
        $userId = $request['user_id'];
        // check action [star/unstar]
        $favoriteStatus = Chatify::inFavorite($userId) ? 0 : 1;
        Chatify::makeInFavorite($userId, $favoriteStatus);

        // send the response
        return Response::json([
            'status' => @$favoriteStatus,
        ], 200);
    }

    /**
     * Get favorites list
     *
     * @param Request $request
     * @return JsonResponse|void
     */
    public function getFavorites(Request $request)
    {
        $favoritesList = null;
        $favorites = Favorite::where('user_id', Auth::user()->id);
        foreach ($favorites->get() as $favorite) {
            // get user data
            $user = User::where('id', $favorite->favorite_id)->first();
            $favoritesList .= view('Chatify::layouts.favorite', [
                'user' => $user,
            ]);
        }
        // send the response
        return Response::json([
            'count' => $favorites->count(),
            'favorites' => $favorites->count() > 0
                ? $favoritesList
                : 0,
        ], 200);
    }

    /**
     * Search in messenger
     *
     * @param Request $request
     * @return JsonResponse|void
     */
    public function search(Request $request)
    {
        $getRecords = null;
        $input = trim(filter_var($request['input']));
        
        // Get user IDs that have conversations with the authenticated user
        $conversationUserIds = DB::table('conversation_participants as cp1')
            ->join('conversation_participants as cp2', 'cp1.conversation_id', '=', 'cp2.conversation_id')
            ->where('cp1.user_id', Auth::user()->id)
            ->where('cp2.user_id', '!=', Auth::user()->id)
            ->distinct()
            ->pluck('cp2.user_id');
        
        // Search only from users who have had conversations with the authenticated user
        $records = User::whereIn('id', $conversationUserIds)
            ->where('name', 'LIKE', "%{$input}%")
            ->paginate($request->per_page ?? $this->perPage);
            
        foreach ($records->items() as $record) {
            $getRecords .= view('Chatify::layouts.listItem', [
                'get' => 'search_item',
                'user' => Chatify::getUserWithAvatar($record),
            ])->render();
        }
        if ($records->total() < 1) {
            $getRecords = '<p class="message-hint center-el"><span>Nothing to show.</span></p>';
        }
        // send the response
        return Response::json([
            'records' => $getRecords,
            'total' => $records->total(),
            'last_page' => $records->lastPage()
        ], 200);
    }

    /**
     * Get shared photos
     *
     * @param Request $request
     * @return JsonResponse|void
     */
    public function sharedPhotos(Request $request)
    {
        $shared = Chatify::getSharedPhotos($request['user_id']);
        $sharedPhotos = null;

        // shared with its template
        for ($i = 0; $i < count($shared); $i++) {
            $sharedPhotos .= view('Chatify::layouts.listItem', [
                'get' => 'sharedPhoto',
                'image' => Chatify::getAttachmentUrl($shared[$i]),
            ])->render();
        }
        // send the response
        return Response::json([
            'shared' => count($shared) > 0 ? $sharedPhotos : '<p class="message-hint"><span>Nothing shared yet</span></p>',
        ], 200);
    }

    /**
     * Delete conversation
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deleteConversation(Request $request)
    {
        // delete
        $delete = Chatify::deleteConversation($request['id']);

        // send the response
        return Response::json([
            'deleted' => $delete ? 1 : 0,
        ], 200);
    }

    /**
     * Delete message
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function deleteMessage(Request $request)
    {
        // delete
        $delete = Chatify::deleteMessage($request['id']);

        // send the response
        return Response::json([
            'deleted' => $delete ? 1 : 0,
        ], 200);
    }

    public function updateSettings(Request $request)
    {
        $msg = null;
        $error = $success = 0;

        // dark mode
        if ($request['dark_mode']) {
            $request['dark_mode'] == "dark"
                ? User::where('id', Auth::user()->id)->update(['dark_mode' => 1])  // Make Dark
                : User::where('id', Auth::user()->id)->update(['dark_mode' => 0]); // Make Light
        }

        // If messenger color selected
        if ($request['messengerColor']) {
            $messenger_color = trim(filter_var($request['messengerColor']));
            User::where('id', Auth::user()->id)
                ->update(['messenger_color' => $messenger_color]);
        }
        // if there is a [file]
        if ($request->hasFile('avatar')) {
            // allowed extensions
            $allowed_images = Chatify::getAllowedImages();

            $file = $request->file('avatar');
            // check file size
            if ($file->getSize() < Chatify::getMaxUploadSize()) {
                if (in_array(strtolower($file->extension()), $allowed_images)) {
                    // delete the older one
                    if (Auth::user()->avatar != config('chatify.user_avatar.default')) {
                        $avatar = Auth::user()->avatar;
                        if (Chatify::storage()->exists($avatar)) {
                            Chatify::storage()->delete($avatar);
                        }
                    }
                    // upload
                    $avatar = Str::uuid() . "." . $file->extension();
                    $update = User::where('id', Auth::user()->id)->update(['avatar' => $avatar]);
                    $file->storeAs(config('chatify.user_avatar.folder'), $avatar, config('chatify.storage_disk_name'));
                    $success = $update ? 1 : 0;
                } else {
                    $msg = "File extension not allowed!";
                    $error = 1;
                }
            } else {
                $msg = "File size you are trying to upload is too large!";
                $error = 1;
            }
        }

        // send the response
        return Response::json([
            'status' => $success ? 1 : 0,
            'error' => $error ? 1 : 0,
            'message' => $error ? $msg : 0,
        ], 200);
    }

    /**
     * Set user's active status
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function setActiveStatus(Request $request)
    {
        $activeStatus = $request['status'] > 0 ? 1 : 0;
        $status = User::where('id', Auth::user()->id)->update(['active_status' => $activeStatus]);
        return Response::json([
            'status' => $status,
        ], 200);
    }

    /**
     * Update project topic for chat session
     *
     * @param Request $request
     * @param int $conversationId
     * @return JsonResponse
     */
    public function updateProjectTopic(Request $request, $conversationId)
    {
        try {
            // Only consumer can change project topic
            if (Auth::user()->role !== 'consumer') {
                return Response::json([
                    'success' => false,
                    'message' => 'Only consumers can change project topics'
                ], 403);
            }

            $conversation = Conversation::findOrFail($conversationId);
            
            // Check if user is a participant
            $isParticipant = $conversation->participants()
                ->where('user_id', Auth::id())
                ->exists();
            
            if (!$isParticipant) {
                return Response::json([
                    'success' => false,
                    'message' => 'You are not a participant in this conversation'
                ], 403);
            }

            $projectId = $request->input('project_id');

            if ($projectId && !Project::whereKey($projectId)->where('consumer_id', Auth::id())->exists()) {
                return Response::json([
                    'success' => false,
                    'message' => 'Project not found'
                ], 404);
            }
            
            // Update conversation's project_id
            $conversation->update([
                'project_id' => $projectId
            ]);

            $project = null;
            if ($projectId) {
                $project = Project::find($projectId);
            }

            return Response::json([
                'success' => true,
                'message' => 'Project topic updated successfully',
                'project' => $project ? [
                    'id' => $project->id,
                    'title' => $project->title,
                    'description' => $project->description
                ] : null
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return Response::json([
                'success' => false,
                'message' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            report($e);
            return Response::json([
                'success' => false,
                'message' => 'Failed to update project topic',
            ], 500);
        }
    }

    /**
     * Update conversation title
     *
     * @param Request $request
     * @param int $conversationId
     * @return JsonResponse
     */
    public function updateConversationTitle(Request $request, $conversationId)
    {
        try {
            // Only consumer can update conversation title
            if (Auth::user()->role !== 'consumer') {
                return Response::json([
                    'success' => false,
                    'message' => 'Only consumers can update conversation title'
                ], 403);
            }

            $request->validate([
                'title' => 'nullable|string|max:255'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            
            // Check if user is a participant in this conversation
            $isParticipant = $conversation->participants()
                ->where('user_id', Auth::id())
                ->exists();
            
            if (!$isParticipant) {
                return Response::json([
                    'success' => false,
                    'message' => 'You are not a participant in this conversation'
                ], 403);
            }

            $conversation->update([
                'title' => $request->input('title')
            ]);

            return Response::json([
                'success' => true,
                'message' => 'Conversation title updated successfully',
                'title' => $conversation->title ?? 'No conversation title'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return Response::json([
                'success' => false,
                'message' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            report($e);
            return Response::json([
                'success' => false,
                'message' => 'Failed to update conversation title',
            ], 500);
        }
    }

    /**
     * Send agreement request message to developer
     *
     * @param Request $request
     * @param int $conversationId
     * @return JsonResponse
     */
    public function sendAgreementRequest(Request $request, $conversationId)
    {
        try {
            // Only consumer can request agreement
            if (Auth::user()->role !== 'consumer') {
                return Response::json([
                    'success' => false,
                    'message' => 'Only consumers can request agreements'
                ], 403);
            }

            $conversation = Conversation::findOrFail($conversationId);
            
            // Check if user is a participant
            $isParticipant = $conversation->participants()
                ->where('user_id', Auth::id())
                ->exists();
            
            if (!$isParticipant) {
                return Response::json([
                    'success' => false,
                    'message' => 'You are not a participant in this conversation'
                ], 403);
            }

            // Get the developer (other participant)
            $developerParticipant = ConversationParticipant::where('conversation_id', $conversationId)
                ->where('user_id', '!=', Auth::id())
                ->first();

            if (!$developerParticipant) {
                return Response::json([
                    'success' => false,
                    'message' => 'Developer not found in conversation'
                ], 404);
            }

            $developerId = $developerParticipant->user_id;
            $customerId = Auth::id();
            $projectId = $conversation->project_id;
            
            // Create message with metadata containing the agreement button
            $metadata = [
                'type' => 'agreement_request',
                'project_id' => $projectId,
                'to_id' => $customerId,
                'button_text' => 'Buat Agreement',
            ];

            $messageBody = $request->input('message', 'Saya ingin meminta Anda untuk membuat agreement formal untuk proyek ini.');

            // Save message to database
            $message = Chatify::newMessage([
                'from_id' => Auth::user()->id,
                'to_id' => $developerId,
                'body' => htmlentities(trim($messageBody), ENT_QUOTES, 'UTF-8'),
                'attachment' => null,
            ]);

            // Update message with metadata
            $message->update([
                'metadata' => json_encode($metadata)
            ]);

            // Parse message data
            $messageData = Chatify::parseMessage($message);
            $messageData['metadata'] = $metadata;
            $messageData['project_agreement_id'] = $message->project_agreement_id;

            // Push to Pusher for realtime
            if (Auth::user()->id != $developerId) {
                Chatify::push("private-chatify." . $developerId, 'messaging', [
                    'from_id' => Auth::user()->id,
                    'to_id' => $developerId,
                    'message' => Chatify::messageCard($messageData, true)
                ]);
            }

            return Response::json([
                'success' => true,
                'message' => 'Agreement request sent successfully',
                'messageHtml' => Chatify::messageCard($messageData)
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return Response::json([
                'success' => false,
                'message' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            report($e);
            return Response::json([
                'success' => false,
                'message' => 'Failed to send agreement request',
            ], 500);
        }
    }
}
