<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'nullable|string',
            'conversation_history' => 'nullable|array',
            'session_id' => 'nullable|string',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:10240', // 10MB max
        ]);

        // メッセージまたはファイルのいずれかが必要
        if (empty($request->message) && !$request->hasFile('attachments')) {
            return response()->json([
                'success' => false,
                'error' => 'メッセージまたはファイルが必要です。',
            ], 400);
        }

        try {
            // セッションIDを取得または生成
            $sessionId = $request->session_id ?? session()->getId();
            
            // ファイルアップロード処理
            $uploadedFiles = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $fileName = time() . '_' . uniqid() . '_' . $file->getClientOriginalName();
                    $filePath = $file->storeAs('attachments', $fileName, 'public');
                    
                    $attachment = Attachment::create([
                        'session_id' => $sessionId,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_type' => strpos($file->getMimeType(), 'image/') === 0 ? 'image' : 'document',
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                    
                    $uploadedFiles[] = [
                        'id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_path' => Storage::url($filePath),
                        'file_type' => $attachment->file_type,
                    ];
                }
            }
            
            $pythonServiceUrl = env('PYTHON_SERVICE_URL', 'http://python_service:8000');
            
            // 画像がある場合はbase64エンコードして送信
            $imageData = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    if (strpos($file->getMimeType(), 'image/') === 0) {
                        try {
                            $imageData[] = [
                                'data' => base64_encode(file_get_contents($file->getRealPath())),
                                'mime_type' => $file->getMimeType(),
                            ];
                        } catch (\Exception $e) {
                            Log::error('Image encoding error', [
                                'file' => $file->getClientOriginalName(),
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }
                }
            }
            
            // conversation_historyが文字列の場合はJSONデコード
            $conversationHistory = $request->conversation_history;
            if (is_string($conversationHistory)) {
                $conversationHistory = json_decode($conversationHistory, true) ?? [];
            }
            // nullの場合は空配列に変換
            if ($conversationHistory === null || !is_array($conversationHistory)) {
                $conversationHistory = [];
            }
            
            // メッセージを安全に取得
            $message = is_string($request->message) ? $request->message : ($request->message ?? '');
            
            Log::info('Sending request to Python service', [
                'url' => $pythonServiceUrl . '/chat',
                'has_images' => count($imageData) > 0,
                'image_count' => count($imageData),
                'message_length' => strlen($message),
            ]);
            
            try {
                $response = Http::timeout(90)
                    ->connectTimeout(10)
                    ->post($pythonServiceUrl . '/chat', [
                        'message' => $message,
                        'conversation_history' => $conversationHistory,
                        'images' => $imageData,
                    ]);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error('Python service connection error', [
                    'url' => $pythonServiceUrl . '/chat',
                    'error' => $e->getMessage(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => 'AIサービスに接続できませんでした。しばらく待ってから再度お試しください。',
                ], 503);
            } catch (\Exception $e) {
                Log::error('Python service request error', [
                    'url' => $pythonServiceUrl . '/chat',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => 'リクエストの送信に失敗しました: ' . $e->getMessage(),
                ], 500);
            }

            if ($response->successful()) {
                $assistantResponse = $response->json()['response'];
                
                // データベースに会話履歴を保存
                $conversation = Conversation::create([
                    'session_id' => $sessionId,
                    'user_message' => $message,
                    'assistant_message' => $assistantResponse,
                ]);
                
                // アップロードしたファイルを会話に関連付け
                if (!empty($uploadedFiles)) {
                    Attachment::whereIn('id', array_column($uploadedFiles, 'id'))
                        ->update(['conversation_id' => $conversation->id]);
                }
                
                return response()->json([
                    'success' => true,
                    'response' => $assistantResponse,
                    'session_id' => $sessionId,
                    'attachments' => $uploadedFiles,
                ]);
            } else {
                $errorBody = $response->body();
                $errorData = null;
                try {
                    $errorData = json_decode($errorBody, true);
                } catch (\Exception $e) {
                    // JSON解析失敗時はそのまま使用
                }
                
                Log::error('Python service error', [
                    'status' => $response->status(),
                    'body' => $errorBody,
                    'error_data' => $errorData,
                ]);
                
                $errorMessage = 'AIサービスとの通信に失敗しました。';
                if ($errorData && isset($errorData['detail'])) {
                    $detail = $errorData['detail'];
                    if (is_array($detail)) {
                        $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
                    }
                    $errorMessage .= ' (' . $detail . ')';
                } elseif ($response->status() === 422) {
                    $errorMessage .= ' (リクエストの形式が正しくありません)';
                } elseif ($response->status() === 500) {
                    $errorMessage .= ' (サーバーエラー)';
                } elseif ($response->status() === 404) {
                    $errorMessage .= ' (サービスが見つかりません)';
                } elseif ($response->status() === 0) {
                    $errorMessage .= ' (接続できませんでした)';
                }
                
                return response()->json([
                    'success' => false,
                    'error' => $errorMessage,
                ], $response->status() ?: 500);
            }
        } catch (\Exception $e) {
            Log::error('Chat error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'エラーが発生しました: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 会話履歴を取得
     */
    public function getHistory(Request $request)
    {
        $sessionId = $request->session_id ?? session()->getId();
        
        $conversations = Conversation::where('session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get();
        
        $history = [];
        foreach ($conversations as $conv) {
            $history[] = [
                'role' => 'user',
                'content' => $conv->user_message,
            ];
            $history[] = [
                'role' => 'assistant',
                'content' => $conv->assistant_message,
            ];
        }
        
        return response()->json([
            'success' => true,
            'history' => $history,
            'session_id' => $sessionId,
        ]);
    }

    /**
     * テキストを音声に変換
     */
    public function textToSpeech(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:4096',
            'voice' => 'nullable|string|in:alloy,echo,fable,onyx,nova,shimmer',
        ]);

        try {
            $pythonServiceUrl = env('PYTHON_SERVICE_URL', 'http://python_service:8000');
            
            $response = Http::timeout(30)->post($pythonServiceUrl . '/tts', [
                'text' => $request->text,
                'voice' => $request->voice ?? 'alloy',
            ]);

            if (!$response->successful()) {
                Log::error('TTS API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => '音声合成に失敗しました。',
                ], $response->status() ?: 500);
            }

            // 音声データを直接返す
            return response($response->body())
                ->header('Content-Type', 'audio/mpeg')
                ->header('Content-Disposition', 'inline; filename=speech.mp3');
                
        } catch (\Exception $e) {
            Log::error('TTS error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'error' => '音声合成エラー: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * 九九の問題を生成
     */
    public function generateMultiplicationQuiz(Request $request)
    {
        $request->validate([
            'count' => 'nullable|integer|min:1|max:20',
            'min_num' => 'nullable|integer|min:1|max:9',
            'max_num' => 'nullable|integer|min:1|max:9',
        ]);

        try {
            $pythonServiceUrl = env('PYTHON_SERVICE_URL', 'http://python_service:8000');
            
            $response = Http::timeout(10)->post($pythonServiceUrl . '/multiplication-quiz', [
                'count' => $request->count ?? 5,
                'min_num' => $request->min_num ?? 1,
                'max_num' => $request->max_num ?? 9,
            ]);

            if (!$response->successful()) {
                Log::error('Multiplication quiz API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                
                return response()->json([
                    'success' => false,
                    'error' => '問題生成に失敗しました。',
                ], $response->status() ?: 500);
            }

            return response()->json([
                'success' => true,
                'problems' => $response->json()['problems'],
            ]);
                
        } catch (\Exception $e) {
            Log::error('Multiplication quiz error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json([
                'success' => false,
                'error' => '問題生成エラー: ' . $e->getMessage(),
            ], 500);
        }
    }
}
