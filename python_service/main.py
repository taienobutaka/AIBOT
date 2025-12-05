from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import StreamingResponse
from pydantic import BaseModel
from langchain_openai import ChatOpenAI
from langchain_core.messages import HumanMessage, AIMessage
from openai import OpenAI
import os
import base64
import io
import random
from dotenv import load_dotenv
from typing import Optional, List

load_dotenv()

app = FastAPI()

# CORS設定
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# OpenAI APIキーを取得
openai_api_key = os.getenv("OPENAI_API_KEY")

if not openai_api_key or openai_api_key == "your-api-key-here":
    print("警告: OPENAI_API_KEYが設定されていません。.envファイルを確認してください。")

# ChatOpenAIモデルを初期化
chat_model = ChatOpenAI(
    model_name="gpt-3.5-turbo",
    temperature=0.7,
    openai_api_key=openai_api_key
)

# OpenAIクライアントを初期化（画像認識用）
openai_client = OpenAI(api_key=openai_api_key) if openai_api_key else None

class ImageData(BaseModel):
    data: str  # base64 encoded image
    mime_type: str

class ChatRequest(BaseModel):
    message: Optional[str] = ""
    conversation_history: list = []
    images: Optional[List[ImageData]] = []

class ChatResponse(BaseModel):
    response: str

@app.get("/")
def read_root():
    return {"message": "AIBOT Python Service is running"}

@app.post("/chat", response_model=ChatResponse)
async def chat(request: ChatRequest):
    try:
        print(f"Received chat request: message='{request.message}', images={len(request.images) if request.images else 0}")
        
        # メッセージが空の場合はデフォルトメッセージを設定
        message = request.message if request.message else "この画像について説明してください"
        
        # 画像がある場合はVision APIを使用
        if request.images and len(request.images) > 0 and openai_client:
            # Vision APIを使用して画像を分析
            content = [{"type": "text", "text": message}]
            
            for img in request.images:
                content.append({
                    "type": "image_url",
                    "image_url": {
                        "url": f"data:{img.mime_type};base64,{img.data}"
                    }
                })
            
            # 会話履歴を構築
            messages = []
            for msg in request.conversation_history:
                if msg.get("role") == "user":
                    messages.append({"role": "user", "content": msg.get("content", "")})
                elif msg.get("role") == "assistant":
                    messages.append({"role": "assistant", "content": msg.get("content", "")})
            
            # 現在のメッセージ（画像付き）を追加
            messages.append({"role": "user", "content": content})
            
            # Vision APIに送信
            try:
                print(f"Calling Vision API with {len(request.images)} images")
                print(f"Message: {message}")
                print(f"Messages count: {len(messages)}")
                
                response = openai_client.chat.completions.create(
                    model="gpt-4o",  # 最新のVision対応モデル
                    messages=messages,
                    max_tokens=1000
                )
                
                print(f"Vision API response received")
                return ChatResponse(response=response.choices[0].message.content)
            except Exception as vision_error:
                # Vision APIが失敗した場合は通常のチャットにフォールバック
                import traceback
                error_trace = traceback.format_exc()
                print(f"Vision API error: {str(vision_error)}")
                print(f"Traceback: {error_trace}")
                
                messages_text = []
                for msg in request.conversation_history:
                    if msg.get("role") == "user":
                        messages_text.append(HumanMessage(content=msg.get("content", "")))
                    elif msg.get("role") == "assistant":
                        messages_text.append(AIMessage(content=msg.get("content", "")))
                
                messages_text.append(HumanMessage(content=message + " (画像が添付されていますが、画像認識に失敗しました)"))
                response = chat_model.invoke(messages_text)
                return ChatResponse(response=response.content)
        else:
            # 通常のテキストチャット
            messages = []
            for msg in request.conversation_history:
                if msg.get("role") == "user":
                    messages.append(HumanMessage(content=msg.get("content", "")))
                elif msg.get("role") == "assistant":
                    messages.append(AIMessage(content=msg.get("content", "")))
            
            # 現在のメッセージを追加
            messages.append(HumanMessage(content=message))
            
            # LLMに送信
            response = chat_model.invoke(messages)
            
            return ChatResponse(response=response.content)
    except Exception as e:
        import traceback
        error_trace = traceback.format_exc()
        print(f"Error in chat endpoint: {str(e)}")
        print(f"Traceback: {error_trace}")
        raise HTTPException(status_code=500, detail=f"エラーが発生しました: {str(e)}")

@app.get("/health")
def health_check():
    return {"status": "healthy"}

class TTSRequest(BaseModel):
    text: str
    voice: Optional[str] = "nova"  # alloy, echo, fable, onyx, nova, shimmer
    speed: Optional[float] = 1.05  # 0.25 - 4.0, 少し速めで自然に

@app.post("/tts")
async def text_to_speech(request: TTSRequest):
    """
    OpenAI TTS APIを使用してテキストを音声に変換
    より自然な会話スタイルに最適化
    """
    try:
        if not openai_client:
            raise HTTPException(status_code=500, detail="OpenAI APIキーが設定されていません")
        
        # テキストの前処理：より自然な読み上げのため
        processed_text = preprocess_text_for_speech(request.text)
        
        print(f"TTS request: text='{processed_text[:50]}...', voice={request.voice}, speed={request.speed}")
        
        # OpenAI TTS APIを呼び出し（HDモデルを使用）
        response = openai_client.audio.speech.create(
            model="tts-1-hd",  # 高品質モデル
            voice=request.voice,
            input=processed_text,
            response_format="mp3",
            speed=request.speed  # 読み上げ速度
        )
        
        # 音声データをバイトストリームとして返す
        audio_stream = io.BytesIO(response.content)
        
        return StreamingResponse(
            audio_stream,
            media_type="audio/mpeg",
            headers={
                "Content-Disposition": "inline; filename=speech.mp3"
            }
        )
    except Exception as e:
        import traceback
        error_trace = traceback.format_exc()
        print(f"Error in TTS endpoint: {str(e)}")
        print(f"Traceback: {error_trace}")
        raise HTTPException(status_code=500, detail=f"音声合成エラー: {str(e)}")

def preprocess_text_for_speech(text: str) -> str:
    """
    音声合成のためのテキスト前処理
    より自然な話し方になるように調整
    """
    import re
    
    # コードブロックや技術的な記号を削除
    text = re.sub(r'```[^`]*```', 'コードブロックを省略します。', text)
    text = re.sub(r'`[^`]+`', '', text)
    
    # URLを読みやすく
    text = re.sub(r'https?://[^\s]+', 'URL', text)
    
    # 特殊文字を読みやすく
    text = text.replace('&', 'および')
    text = text.replace('#', 'ハッシュタグ')
    text = text.replace('@', 'アットマーク')
    
    # マークダウンの見出しを自然に
    text = re.sub(r'^#{1,6}\s+', '', text, flags=re.MULTILINE)
    
    # リストの記号を削除
    text = re.sub(r'^[\*\-\+]\s+', '', text, flags=re.MULTILINE)
    text = re.sub(r'^\d+\.\s+', '', text, flags=re.MULTILINE)
    
    # 複数の改行を適度な間（ポーズ）に
    text = re.sub(r'\n{3,}', '\n\n', text)
    text = re.sub(r'\n\n', '。 ', text)  # 段落の間に間を入れる
    text = re.sub(r'\n', '。 ', text)
    
    # 連続するスペースを整理
    text = re.sub(r'\s+', ' ', text)
    
    # 絵文字を説明テキストに変換（一般的なもの）
    emoji_map = {
        '✅': 'チェック',
        '❌': 'バツ',
        '⭐': '星',
        '👍': 'いいね',
        '🚀': 'ロケット',
        '🎉': 'お祝い',
        '💡': 'アイデア',
        '⚠️': '警告',
        'ℹ️': '情報',
    }
    
    for emoji, desc in emoji_map.items():
        text = text.replace(emoji, desc)
    
    # 残りの絵文字を削除（読み上げには不適切なため）
    text = re.sub(r'[\U0001F300-\U0001F9FF]', '', text)
    
    # 最後に余分なスペースを削除
    text = text.strip()
    
    # 空の場合はデフォルトメッセージ
    if not text:
        text = "こんにちは。"
    
    return text

class MultiplicationQuizRequest(BaseModel):
    count: Optional[int] = 5  # 問題数
    min_num: Optional[int] = 1  # 最小の数
    max_num: Optional[int] = 9  # 最大の数

class MultiplicationQuizResponse(BaseModel):
    problems: List[dict]

@app.post("/multiplication-quiz", response_model=MultiplicationQuizResponse)
async def generate_multiplication_quiz(request: MultiplicationQuizRequest):
    """
    九九の問題を生成する
    """
    try:
        problems = []
        count = min(request.count, 20)  # 最大20問まで
        
        for i in range(count):
            # ランダムな数字を生成
            num1 = random.randint(request.min_num, request.max_num)
            num2 = random.randint(request.min_num, request.max_num)
            answer = num1 * num2
            
            problems.append({
                "number": i + 1,
                "num1": num1,
                "num2": num2,
                "answer": answer,
                "question": f"{num1} × {num2}"
            })
        
        return MultiplicationQuizResponse(problems=problems)
        
    except Exception as e:
        import traceback
        error_trace = traceback.format_exc()
        print(f"Error in multiplication quiz endpoint: {str(e)}")
        print(f"Traceback: {error_trace}")
        raise HTTPException(status_code=500, detail=f"問題生成エラー: {str(e)}")
