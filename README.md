# AIBOT - 自然な会話 AI

OpenAI API を活用した、音声認識・画像認識・自然な音声応答が可能な高機能 AI チャットボットアプリケーションです。

## 主な機能

### 💬 チャット機能

- **テキストチャット**: 自然な日本語での会話
- **会話履歴の保持**: セッションベースで会話を記憶
- **リアルタイム応答**: タイピングインジケーター付き

### 🎤 音声機能

- **音声入力**: Web Speech API による音声認識
- **音声出力**: OpenAI TTS-1-HD API による自然な音声合成
- **音声モード切替**: テキストモードと音声モードの簡単な切り替え
- **高品質音声**: 6 種類の音声から選択可能（デフォルト: nova）
- **自然な発話**: テキストの前処理により会話的な読み上げを実現
- **連続音声モード**: 九九モードで自動的に音声認識が継続

### ✏️ 九九モード（学習機能）

- **自動問題生成**: 1〜9 の掛け算問題をランダム生成
- **連続音声認識**: 音声での回答に自動対応
- **日本語 TTS**: 問題を日本語で読み上げ（例：「7 かける 4 は?」）
- **音声数字認識**: 日本語（「にじゅうはち」）と数字（「28」）の両方に対応
- **効果音フィードバック**: 正解・不正解を音で即座にフィードバック
- **自動進行**: 回答後、自動的に次の問題へ
- **ハンズフリー学習**: 一度 🎤 ボタンを押すだけで連続学習可能

### 🖼️ 画像認識

- **ドラッグ&ドロップ**: 簡単なファイルアップロード
- **画像分析**: OpenAI Vision API（GPT-4o）による画像認識
- **複数画像対応**: 一度に複数の画像を送信可能
- **ファイルプレビュー**: アップロード前の画像確認

### 📎 ファイル管理

- **添付ファイル**: 画像、PDF、Word、テキストファイルに対応
- **ストレージ管理**: Laravel Storage 機能による安全な保存
- **セッション紐付け**: ファイルと会話の関連付け

## 技術スタック

### バックエンド

- **Laravel 10.x** - PHP フレームワーク
  - Eloquent ORM
  - Session 管理
  - File Storage
  - API Routes
- **PHP 8.2** - プログラミング言語
- **MySQL 8.0** - リレーショナルデータベース
  - 会話履歴の永続化
  - 添付ファイル情報の管理

### Python AI サービス

- **FastAPI** - 高速な Python Web フレームワーク
- **LangChain** - LLM アプリケーションフレームワーク
  - ChatOpenAI 統合
  - メッセージ履歴管理
- **OpenAI Python SDK** - OpenAI API クライアント
  - GPT-3.5-turbo（テキストチャット）
  - GPT-4o（Vision: 画像認識）
  - TTS-1-HD（音声合成）
  - 九九問題生成エンドポイント

### フロントエンド

- **Vanilla JavaScript** - フレームワークレス
- **Web Speech API** - 音声認識（ja-JP）
- **Web Audio API** - 効果音生成（オシレーター）
- **Audio API** - 音声再生
- **Drag & Drop API** - ファイルアップロード
- **Fetch API** - 非同期通信
- **CSS3** - モダンな UI デザイン
  - 外部 CSS ファイル（/public/css/chat.css）
  - グラデーション
  - アニメーション
  - レスポンシブデザイン

### インフラ・ツール

- **Docker & Docker Compose** - コンテナ化
- **Nginx** - Web サーバー
- **Supervisor** - プロセス管理
- **phpMyAdmin** - データベース管理ツール
- **Git** - バージョン管理

### 外部 API

- **OpenAI API** - AI 機能のコア
  - GPT-3.5-turbo: 日常会話
  - GPT-4o: 画像認識・高度な会話
  - TTS-1-HD: 高品質音声合成（6 種類の音声）
- **Web Speech API** - ブラウザネイティブの音声認識

## アーキテクチャ

```
┌─────────────────┐
│   ブラウザ      │
│  (Frontend)     │
│  - JavaScript   │
│  - CSS3         │
└────────┬────────┘
         │ HTTP/AJAX
         ▼
┌─────────────────┐
│   Nginx         │
│  Webサーバー    │
└────────┬────────┘
         │
         ▼
┌─────────────────┐      ┌──────────────────┐
│   Laravel       │◄────►│   MySQL          │
│  (Backend API)  │      │  (Database)      │
│  - Routes       │      │  - conversations │
│  - Controllers  │      │  - attachments   │
│  - Models       │      └──────────────────┘
└────────┬────────┘
         │ HTTP
         ▼
┌─────────────────┐      ┌──────────────────┐
│  FastAPI        │◄────►│  OpenAI API      │
│ (Python Service)│      │  - GPT Models    │
│  - LangChain    │      │  - Vision API    │
│  - TTS Handler  │      │  - TTS API       │
└─────────────────┘      └──────────────────┘
```

## セットアップ

### 1. 環境変数の設定

プロジェクトルートの `.env` ファイルに OpenAI API キーを設定してください：

```
OPENAI_API_KEY=your-api-key-here
```

### 2. 初期セットアップと起動

**簡単な方法（推奨）:**

```bash
make init
```

このコマンドで以下が自動実行されます：

- Docker コンテナのビルド
- コンテナの起動
- データベースマイグレーション
- ストレージのシンボリックリンク作成

**手動で実行する場合:**

```bash
# Dockerコンテナのビルドと起動
docker-compose up -d --build

# マイグレーション実行
docker exec aibot_laravel php artisan migrate

# ストレージのシンボリックリンク作成
docker exec aibot_laravel php artisan storage:link
```

```

### 3. アクセス

ブラウザで以下のURLにアクセス：

- **メインアプリケーション**: http://localhost/
- **phpMyAdmin**: http://localhost:8080/

**phpMyAdminのログイン情報:**
- サーバー: `mysql` (自動設定)
- ユーザー名: `aibot_user`
- パスワード: `aibot_password`
- または、rootユーザーでログインする場合：
  - ユーザー名: `root`
  - パスワード: `rootpassword`

### 4. 音声機能の使い方

#### 音声入力
1. マイクボタン（🎤）をクリック
2. ブラウザのマイク許可を承認
3. 話した内容が自動的にテキスト化されます

#### 音声出力（2つの方法）
1. **音声モード**: ヘッダーの切替ボタンで音声モードをON
   - AIの回答が自動的に音声で読み上げられます
2. **個別再生**: 各メッセージの「🔊 音声で聞く」ボタンをクリック

#### 九九モード（学習機能）
1. **九九モードボタン**（📝）をクリックしてON
   - 自動的に連続音声モードが開始されます（🎤が🔴に変化）
2. **問題の読み上げ**: 問題が日本語で音声読み上げされます（例：「7かける4は?」）
3. **音声で回答**: 読み上げ完了後、自動で音声認識が開始
   - 日本語で回答: 「にじゅうはち」
   - 数字で回答: 「28」
   - どちらの形式でも認識可能
4. **効果音フィードバック**: 正解は明るい音、不正解は低い音
5. **自動進行**: 回答後、自動的に次の問題が生成されます
6. **停止**: 🔴ボタンをクリックで連続音声モード停止、または九九モードボタンでOFF

**九九モードの特徴:**
- ハンズフリーで学習可能（一度開始すれば連続して問題を解ける）
- TTS読み上げ完了を確実に待ってから音声認識を開始（誤認識防止）
- 問題ごとにインデックス管理され、履歴として画面に残る
- 通常チャット入力は自動的に無効化（誤操作防止）

#### サポートされる音声
- **nova** (デフォルト): 明るく自然な女性の声
- **alloy**: バランスの取れた中性的な声
- **echo**: 男性的な声
- **fable**: イギリス英語風の声
- **onyx**: 深みのある男性の声
- **shimmer**: 柔らかく優しい女性の声

## データベース構造

### conversations テーブル
会話履歴を保存

| カラム名 | 型 | 説明 |
|---------|-----|------|
| id | BIGINT | 主キー |
| session_id | VARCHAR(255) | セッションID |
| user_message | TEXT | ユーザーのメッセージ |
| assistant_message | TEXT | AIの応答 |
| created_at | TIMESTAMP | 作成日時 |

### attachments テーブル
添付ファイル情報を保存

| カラム名 | 型 | 説明 |
|---------|-----|------|
| id | BIGINT | 主キー |
| session_id | VARCHAR(255) | セッションID |
| file_name | VARCHAR(255) | ファイル名 |
| file_path | VARCHAR(255) | 保存パス |
| file_type | VARCHAR(50) | ファイルタイプ |
| mime_type | VARCHAR(100) | MIMEタイプ |
| file_size | INTEGER | ファイルサイズ |
| created_at | TIMESTAMP | アップロード日時 |

## プロジェクト構造

```

aibot/
├── docker-compose.yml # Docker Compose 設定
├── Makefile # 便利なコマンド集
├── .env # 環境変数（OpenAI API キー等）
│
├── laravel/ # Laravel アプリケーション
│ ├── app/
│ │ ├── Http/
│ │ │ └── Controllers/
│ │ │ └── ChatController.php # チャット・TTS API
│ │ └── Models/
│ │ ├── Conversation.php # 会話履歴モデル
│ │ └── Attachment.php # 添付ファイルモデル
│ ├── routes/
│ │ ├── api.php # API ルート
│ │ └── web.php # Web ルート
│ ├── resources/
│ │ └── views/
│ │ └── chat.blade.php # チャット UI
│ ├── public/
│ │ └── css/
│ │ └── chat.css # 外部スタイルシート
│ ├── database/
│ │ └── migrations/ # DB マイグレーション
│ ├── public/
│ │ └── storage/ # 公開ストレージ
│ ├── storage/
│ │ └── app/
│ │ └── public/
│ │ └── attachments/ # アップロードファイル
│ ├── Dockerfile # Laravel 用 Dockerfile
│ └── composer.json # PHP 依存関係
│
└── python_service/ # Python マイクロサービス
├── main.py # FastAPI アプリケーション
│ # - /chat エンドポイント
│ # - /tts エンドポイント
│ # - /multiplication-quiz エンドポイント
│ # - /health ヘルスチェック
├── requirements.txt # Python 依存関係
│ # - fastapi
│ # - langchain-openai
│ # - openai
└── Dockerfile # Python 用 Dockerfile

````

## API エンドポイント

### Laravel API

#### POST /api/chat
チャットメッセージを送信

**リクエスト:**
```json
{
  "message": "こんにちは",
  "conversation_history": [],
  "session_id": "session-id",
  "attachments": [] // ファイルアップロード (multipart/form-data)
}
````

**レスポンス:**

```json
{
  "success": true,
  "response": "こんにちは！何かお手伝いできることはありますか？",
  "session_id": "session-id"
}
```

#### GET /api/chat/history

会話履歴を取得

**パラメータ:** `session_id`

**レスポンス:**

```json
{
  "success": true,
  "history": [
    { "role": "user", "content": "こんにちは" },
    { "role": "assistant", "content": "こんにちは！" }
  ],
  "session_id": "session-id"
}
```

#### POST /api/tts

テキストを音声に変換

**リクエスト:**

```json
{
  "text": "こんにちは、元気ですか？",
  "voice": "nova"
}
```

**レスポンス:** `audio/mpeg` (MP3 音声データ)

#### POST /api/multiplication-quiz

九九問題を生成

**リクエスト:**

```json
{
  "count": 1,
  "min_num": 1,
  "max_num": 9
}
```

**レスポンス:**

```json
{
  "success": true,
  "problems": [
    {
      "num1": 7,
      "num2": 4,
      "answer": 28,
      "question": "7 × 4"
    }
  ]
}
```

### Python Service API

#### POST /chat

LLM にメッセージを送信

**リクエスト:**

```json
{
  "message": "こんにちは",
  "conversation_history": [],
  "images": [
    {
      "data": "base64_encoded_image",
      "mime_type": "image/jpeg"
    }
  ]
}
```

**レスポンス:**

```json
{
  "response": "AIからの応答"
}
```

#### POST /tts

テキストを音声に変換（OpenAI TTS-1-HD）

**リクエスト:**

```json
{
  "text": "読み上げるテキスト",
  "voice": "nova",
  "speed": 1.05
}
```

**レスポンス:** `audio/mpeg` (MP3 音声データ)

#### GET /health

サービスのヘルスチェック

**レスポンス:**

```json
{
  "status": "healthy"
}
```

## 開発

### よく使うコマンド

```bash
# 初期セットアップ（初回のみ）
make init

# コンテナの起動
make up

# コンテナの停止
make down

# コンテナの再起動
make restart

# ログの確認
make logs              # すべてのログ
make logs-laravel      # Laravelのログ
make logs-python       # Pythonサービスのログ

# キャッシュクリア
make clear-cache

# コンテナの状態確認
make status

# ヘルプ表示
make help
```

### その他のコマンド

```bash
# コンテナに入る
make shell-laravel     # Laravelコンテナ
make shell-python      # Pythonコンテナ
make shell-mysql       # MySQLコンテナ

# データベースマイグレーション
make migrate

# 完全クリーンアップ（データベースも削除）
make clean
```

## トラブルシューティング

### OpenAI API エラー

**症状:** AI が応答しない、音声が生成されない

**解決策:**

```bash
# .envファイルでAPIキーを確認
cat .env | grep OPENAI_API_KEY

# Pythonサービスのログを確認
make logs-python

# APIキーを設定後、再起動
make restart
```

### データベース接続エラー

**症状:** "SQLSTATE[HY000] [2002] Connection refused"

**解決策:**
`.env` ファイルのデータベース設定を確認：

```env
DB_HOST=mysql
DB_DATABASE=aibot_db
DB_USERNAME=aibot_user
DB_PASSWORD=aibot_password
```

MySQL コンテナの起動を確認：

```bash
make status
docker-compose restart mysql
```

### Python サービスが応答しない

**症状:** チャットが動作しない、"503 Service Unavailable"

**解決策:**

```bash
# Pythonサービスの状態確認
docker logs aibot_python

# 依存関係の再インストール
docker-compose build python_service
docker-compose up -d python_service

# エンドポイントの動作確認
curl http://localhost:8000/health
```

### ファイルアップロードエラー

**症状:** 画像がアップロードできない

**解決策:**

```bash
# ストレージのシンボリックリンクを再作成
make shell-laravel
php artisan storage:link

# パーミッションの確認
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

### 音声が再生されない

**症状:** 音声ボタンをクリックしても何も起こらない

**解決策:**

1. ブラウザの開発者ツールでエラーを確認
2. OpenAI API キーが設定されているか確認
3. ブラウザが HTTPS でない場合、一部の音声機能が制限される可能性があります
4. ブラウザのキャッシュをクリア（Ctrl+Shift+R）

### 音声認識が動作しない

**症状:** マイクボタンが機能しない

**解決策:**

1. ブラウザのマイク許可を確認
2. Web Speech API をサポートするブラウザを使用（Chrome、Edge 推奨）
3. HTTPS または localhost でアクセス（セキュリティ要件）

## システム要件

### サーバー環境

- **OS**: Linux、macOS、Windows（WSL2 推奨）
- **Docker**: 20.10 以上
- **Docker Compose**: 2.0 以上
- **メモリ**: 最小 4GB、推奨 8GB 以上
- **ディスク**: 最小 10GB 以上の空き容量

### 開発環境

- **Git**: バージョン管理
- **テキストエディタ**: VS Code 推奨
- **ブラウザ**: Chrome、Edge、Firefox（最新版）

### 必須 API キー

- **OpenAI API Key**: https://platform.openai.com/api-keys
  - GPT-3.5/4.0 アクセス権限
  - Vision API アクセス権限
  - TTS API アクセス権限

## セキュリティ考慮事項

### 実装済みセキュリティ機能

- ✅ CSRF 保護（Laravel 標準）
- ✅ セッション管理
- ✅ ファイルサイズ制限（10MB）
- ✅ ファイルタイプ検証
- ✅ SQL インジェクション対策（Eloquent ORM）
- ✅ XSS 対策（Blade テンプレート）

### 本番環境での推奨事項

- 🔒 HTTPS/SSL 証明書の使用
- 🔒 環境変数の適切な管理
- 🔒 API キーのローテーション
- 🔒 レート制限の実装
- 🔒 ログ監視とアラート
- 🔒 定期的なセキュリティアップデート

## パフォーマンス最適化

### 実装済み最適化

- ⚡ 音声ストリーミング配信
- ⚡ セッションベースのキャッシング
- ⚡ 非同期通信（Fetch API）
- ⚡ ファイルストレージの最適化
- ⚡ データベースインデックス

### スケーリング時の推奨事項

- 📈 Redis 導入（セッション・キャッシュ）
- 📈 CDN 使用（静的ファイル）
- 📈 ロードバランサー
- 📈 データベースレプリケーション
- 📈 OpenAI API のレート制限管理

## ライセンス

このプロジェクトは MIT ライセンスの下で公開されています。

## 更新履歴

### v1.1.0 (2025-12-05)

- ✨ 九九モード（学習機能）追加
- ✨ 連続音声認識機能
- ✨ 日本語 TTS 問題読み上げ（「X かける Y は?」形式）
- ✨ 日本語数字認識（1-81 の漢字・ひらがな対応）
- ✨ 正解・不正解の効果音フィードバック（Web Audio API）
- ✨ 自動問題生成・自動進行機能
- ✨ CSS 外部ファイル化（コード整理）
- 🐛 TTS 読み上げと音声認識のタイミング競合を修正
- 🐛 初回問題での音声認識開始問題を修正
- 🐛 関数定義順序の問題を修正

### v1.0.0 (2025-12-03)

- ✨ 初回リリース
- ✨ チャット機能
- ✨ 音声認識（Web Speech API）
- ✨ 音声合成（OpenAI TTS-1-HD）
- ✨ 画像認識（OpenAI Vision API）
- ✨ ファイルアップロード
- ✨ 会話履歴管理
- ✨ 音声モード切替機能
# AIBOT
