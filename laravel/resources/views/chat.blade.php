<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>AIBOT - 自然な会話AI</title>
    <link rel="stylesheet" href="{{ asset('css/chat.css') }}">
</head>
<body>
    <div class="chat-container" id="chatContainer">
        <div class="drop-overlay" id="dropOverlay">
            <div class="drop-overlay-icon">📎</div>
            <div>ファイルをここにドロップしてください</div>
        </div>
        <div class="chat-header">
            <div class="chat-header-title">🤖 AIBOT - 自然な会話AI</div>
            <div class="header-controls">
                <button class="voice-mode-toggle" id="voiceModeToggle">
                    <span class="toggle-icon">🔇</span>
                    <span class="toggle-text">テキスト</span>
                </button>
                <button class="quiz-mode-toggle" id="quizModeToggle">
                    <span class="toggle-icon">📝</span>
                    <span class="toggle-text">九九モード</span>
                </button>
            </div>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="welcome-message">
                <h2>こんにちは！</h2>
                <p>何でもお気軽に話しかけてください。自然な会話をお楽しみください。</p>
            </div>
        </div>
        <div class="chat-input-container">
            <div class="file-preview" id="filePreview" style="display: none;"></div>
            <form class="chat-input-form" id="chatForm" enctype="multipart/form-data" action="/api/chat" method="POST">
                <div class="file-upload-container">
                    <input 
                        type="file" 
                        class="file-input" 
                        id="fileInput" 
                        multiple
                        accept="image/*,.pdf,.doc,.docx,.txt"
                    >
                    <button type="button" class="file-button" id="fileButton" title="ファイルを添付">
                        📎
                    </button>
                </div>
                <input 
                    type="text" 
                    class="chat-input" 
                    id="messageInput" 
                    placeholder="メッセージを入力してください..." 
                    autocomplete="off"
                    required
                >
                <button type="button" class="mic-button" id="micButton" title="音声入力">
                    🎤
                </button>
                <button type="submit" class="send-button" id="sendButton">送信</button>
            </form>
        </div>
    </div>

    <script>
        const chatMessages = document.getElementById('chatMessages');
        const chatForm = document.getElementById('chatForm');
        const messageInput = document.getElementById('messageInput');
        const sendButton = document.getElementById('sendButton');
        const micButton = document.getElementById('micButton');
        const chatContainer = document.getElementById('chatContainer');
        const dropOverlay = document.getElementById('dropOverlay');
        const voiceModeToggle = document.getElementById('voiceModeToggle');
        const quizModeToggle = document.getElementById('quizModeToggle');
        let conversationHistory = [];
        let recognition = null;
        let isRecording = false;
        let sessionId = localStorage.getItem('session_id') || null;
        let selectedFiles = [];
        let currentAudio = null;
        let isSpeaking = false;
        let isVoiceMode = localStorage.getItem('voiceMode') === 'true' || false;
        let isQuizMode = localStorage.getItem('quizMode') === 'true' || false;
        let selectedVoice = localStorage.getItem('ttsVoice') || 'nova';
        let currentQuizProblems = [];
        let currentQuizIndex = 0;
        let isContinuousVoiceMode = false;  // 連続音声モード
        let quizVoiceRecognition = null;     // 九九専用の音声認識
        let currentQuizAnswer = null;        // 現在の問題の正解
        
        const fileInput = document.getElementById('fileInput');
        const fileButton = document.getElementById('fileButton');
        const filePreview = document.getElementById('filePreview');

        function initSpeechRecognition() {
            if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
                const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                recognition = new SpeechRecognition();
                recognition.lang = 'ja-JP';
                recognition.continuous = false;
                recognition.interimResults = true;

                recognition.onstart = () => {
                    isRecording = true;
                    micButton.classList.add('recording');
                    micButton.textContent = '🔴';
                    micButton.title = '録音中...';
                };

                recognition.onresult = (event) => {
                    let interimTranscript = '';
                    let finalTranscript = '';

                    for (let i = event.resultIndex; i < event.results.length; i++) {
                        const transcript = event.results[i][0].transcript;
                        if (event.results[i].isFinal) {
                            finalTranscript += transcript;
                        } else {
                            interimTranscript += transcript;
                        }
                    }

                    // 暫定結果を表示
                    if (interimTranscript) {
                        messageInput.value = finalTranscript + interimTranscript;
                    }

                    // 最終結果を設定
                    if (finalTranscript) {
                        messageInput.value = finalTranscript;
                    }
                };

                recognition.onerror = (event) => {
                    console.error('音声認識エラー:', event.error);
                    stopRecording();
                    
                    let errorMessage = '音声認識エラー: ';
                    switch(event.error) {
                        case 'no-speech':
                            errorMessage += '音声が検出されませんでした';
                            break;
                        case 'audio-capture':
                            errorMessage += 'マイクにアクセスできません';
                            break;
                        case 'not-allowed':
                            errorMessage += 'マイクの使用が許可されていません';
                            break;
                        default:
                            errorMessage += event.error;
                    }
                    
                    // エラーメッセージを一時的に表示
                    const originalPlaceholder = messageInput.placeholder;
                    messageInput.placeholder = errorMessage;
                    setTimeout(() => {
                        messageInput.placeholder = originalPlaceholder;
                    }, 3000);
                };

                recognition.onend = () => {
                    stopRecording();
                    
                    // 認識結果がある場合は自動送信（九九モード時を除く）
                    if (messageInput.value.trim() && !isQuizMode) {
                        setTimeout(() => {
                            chatForm.dispatchEvent(new Event('submit'));
                        }, 300);
                    }
                };
            } else {
                // 音声認識APIがサポートされていない場合
                micButton.style.display = 'none';
                console.warn('このブラウザは音声認識をサポートしていません');
            }
        }

        // 録音を開始
        function startRecording() {
            if (!recognition) {
                alert('音声認識が利用できません。Chrome、Edge、Safariなどの対応ブラウザをご使用ください。');
                return;
            }

            if (isRecording) {
                stopRecording();
                return;
            }

            try {
                recognition.start();
            } catch (error) {
                console.error('録音開始エラー:', error);
                stopRecording();
            }
        }

        // 録音を停止
        function stopRecording() {
            if (recognition && isRecording) {
                recognition.stop();
            }
            isRecording = false;
            micButton.classList.remove('recording');
            micButton.textContent = '🎤';
            micButton.title = '音声入力';
        }

        // マイクボタンのイベント
        micButton.addEventListener('click', () => {
            // 九九モード時は連続音声モードをトグル
            if (isQuizMode) {
                if (isContinuousVoiceMode) {
                    stopContinuousVoiceMode();
                } else {
                    startContinuousVoiceMode();
                    // 現在問題が表示されている場合は音声認識を開始
                    if (currentQuizAnswer !== null) {
                        setTimeout(() => {
                            startQuizVoiceRecognition();
                        }, 500);
                    }
                }
            } else {
                // 通常のチャットモード
                if (isRecording) {
                    stopRecording();
                } else {
                    startRecording();
                }
            }
        });

        // 初期化
        initSpeechRecognition();
        updateVoiceModeUI();
        updateQuizModeUI();
        
        // ページ読み込み時に会話履歴を読み込む
        loadConversationHistory();

        // メッセージを追加
        function addMessage(content, isUser, skipHistory = false) {
            const welcomeMessage = chatMessages.querySelector('.welcome-message');
            if (welcomeMessage) {
                welcomeMessage.remove();
            }

            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isUser ? 'user' : 'assistant'}`;
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            contentDiv.textContent = content;
            
            messageDiv.appendChild(contentDiv);
            
            // アシスタントのメッセージには音声再生ボタンを追加
            if (!isUser) {
                const actionsDiv = document.createElement('div');
                actionsDiv.className = isVoiceMode ? 'message-actions hidden' : 'message-actions';
                
                const speakerButton = document.createElement('button');
                speakerButton.className = 'speaker-button';
                speakerButton.innerHTML = '🔊 音声で聞く';
                speakerButton.onclick = () => toggleSpeech(content, speakerButton);
                
                actionsDiv.appendChild(speakerButton);
                contentDiv.appendChild(actionsDiv);
                
                // 音声モードの場合は自動的に読み上げ
                if (isVoiceMode && !skipHistory) {
                    setTimeout(() => {
                        speakText(content);
                    }, 300);
                }
            }
            
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;

            // 会話履歴に追加（スキップフラグがfalseの場合のみ）
            if (!skipHistory) {
                conversationHistory.push({
                    role: isUser ? 'user' : 'assistant',
                    content: content
                });
            }
        }

        // データベースから会話履歴を読み込む
        async function loadConversationHistory() {
            if (!sessionId) return;
            
            try {
                const response = await fetch(`/api/chat/history?session_id=${sessionId}`, {
                    method: 'GET',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                
                const data = await response.json();
                if (data.success && data.history.length > 0) {
                    // 会話履歴を表示
                    data.history.forEach(msg => {
                        addMessage(msg.content, msg.role === 'user', true);
                    });
                    // 会話履歴を設定
                    conversationHistory = data.history;
                }
            } catch (error) {
                console.error('会話履歴の読み込みエラー:', error);
            }
        }

        // 音声再生の切り替え（個別ボタン用）
        function toggleSpeech(text, button) {
            // 現在再生中の場合は停止
            if (isSpeaking && currentAudio) {
                currentAudio.pause();
                currentAudio = null;
                isSpeaking = false;
                // すべてのボタンを元に戻す
                document.querySelectorAll('.speaker-button').forEach(btn => {
                    btn.classList.remove('speaking');
                    btn.innerHTML = '🔊 音声で聞く';
                });
                return;
            }

            // 新しい音声を再生
            speakTextWithTTS(text, button);
        }

        // OpenAI TTSを使用してテキストを音声で読み上げ
        async function speakTextWithTTS(text, button = null, onComplete = null) {
            try {
                // 既に再生中の場合は停止
                if (currentAudio) {
                    currentAudio.pause();
                    currentAudio = null;
                }

                isSpeaking = true;
                if (button) {
                    button.classList.add('speaking');
                    button.innerHTML = '⏸️ 停止';
                }

                // TTS APIを呼び出し
                const response = await fetch('/api/tts', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'audio/mpeg'
                    },
                    body: JSON.stringify({
                        text: text,
                        voice: selectedVoice
                    })
                });

                if (!response.ok) {
                    throw new Error('音声合成に失敗しました');
                }

                // 音声データを取得
                const audioBlob = await response.blob();
                const audioUrl = URL.createObjectURL(audioBlob);
                
                currentAudio = new Audio(audioUrl);
                
                // 再生終了時
                currentAudio.onended = () => {
                    isSpeaking = false;
                    if (button) {
                        button.classList.remove('speaking');
                        button.innerHTML = '🔊 音声で聞く';
                    }
                    URL.revokeObjectURL(audioUrl);
                    currentAudio = null;
                    // コールバックを実行（読み上げ完了後の処理）
                    if (onComplete) {
                        setTimeout(() => {
                            onComplete();
                        }, 500);  // 余裕を持って500ms待機
                    }
                };

                // エラー時
                currentAudio.onerror = (e) => {
                    console.error('音声再生エラー:', e);
                    isSpeaking = false;
                    if (button) {
                        button.classList.remove('speaking');
                        button.innerHTML = '🔊 音声で聞く';
                    }
                    URL.revokeObjectURL(audioUrl);
                    currentAudio = null;
                };

                // 音声を再生
                await currentAudio.play();

            } catch (error) {
                console.error('TTS エラー:', error);
                isSpeaking = false;
                if (button) {
                    button.classList.remove('speaking');
                    button.innerHTML = '🔊 音声で聞く';
                }
                // フォールバック: ブラウザのWeb Speech APIを使用
                fallbackToWebSpeech(text);
            }
        }

        // フォールバック: ブラウザのWeb Speech APIを使用
        function fallbackToWebSpeech(text) {
            if ('speechSynthesis' in window) {
                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'ja-JP';
                utterance.rate = 1.0;
                utterance.pitch = 1.0;
                utterance.volume = 1.0;
                window.speechSynthesis.speak(utterance);
            }
        }

        // 音声モードのUI更新
        function updateVoiceModeUI() {
            const toggleIcon = voiceModeToggle.querySelector('.toggle-icon');
            const toggleText = voiceModeToggle.querySelector('.toggle-text');
            
            if (isVoiceMode) {
                voiceModeToggle.classList.add('active');
                toggleIcon.textContent = '🔊';
                toggleText.textContent = '音声モード';
                // 個別の音声ボタンを非表示
                document.querySelectorAll('.message-actions').forEach(actions => {
                    actions.classList.add('hidden');
                });
            } else {
                voiceModeToggle.classList.remove('active');
                toggleIcon.textContent = '🔇';
                toggleText.textContent = 'テキスト';
                // 個別の音声ボタンを表示
                document.querySelectorAll('.message-actions').forEach(actions => {
                    actions.classList.remove('hidden');
                });
            }
        }

        // 音声モード切り替え
        voiceModeToggle.addEventListener('click', () => {
            isVoiceMode = !isVoiceMode;
            localStorage.setItem('voiceMode', isVoiceMode);
            updateVoiceModeUI();
            
            // 音声再生中の場合は停止
            if (isSpeaking && currentAudio) {
                currentAudio.pause();
                currentAudio = null;
                isSpeaking = false;
            }
        });

        // 九九モードのUI更新
        function updateQuizModeUI() {
            const toggleIcon = quizModeToggle.querySelector('.toggle-icon');
            const toggleText = quizModeToggle.querySelector('.toggle-text');
            
            if (isQuizMode) {
                quizModeToggle.classList.add('active');
                toggleIcon.textContent = '✏️';
                toggleText.textContent = '九九モードON';
                // 通常のチャット入力を無効化（マイクボタンは連続音声用に有効）
                messageInput.disabled = true;
                messageInput.placeholder = '九九モード中（🎤で連続音声モード）';
                sendButton.disabled = true;
                micButton.disabled = false;  // マイクボタンは有効に
                micButton.title = '連続音声モード（クリックで開始）';
                fileButton.disabled = true;
            } else {
                quizModeToggle.classList.remove('active');
                toggleIcon.textContent = '📝';
                toggleText.textContent = '九九モード';
                // 通常のチャット入力を有効化
                messageInput.disabled = false;
                messageInput.placeholder = 'メッセージを入力してください...';
                sendButton.disabled = false;
                micButton.disabled = false;
                micButton.title = 'マイク入力';
                fileButton.disabled = false;
                // 連続音声モードを停止
                if (isContinuousVoiceMode) {
                    stopContinuousVoiceMode();
                }
            }
        }

        // 九九モード切り替え
        quizModeToggle.addEventListener('click', async () => {
            isQuizMode = !isQuizMode;
            localStorage.setItem('quizMode', isQuizMode);
            updateQuizModeUI();
            
            console.log(`Quiz mode toggled: ${isQuizMode}`);
            
            if (isQuizMode) {
                // 九九モードON: 最初の1問を生成
                console.log('Quiz mode ON - generating first problem');
                currentQuizIndex = 0;
                currentQuizAnswer = null;
                // 連続音声モードを自動的に開始
                startContinuousVoiceMode();
                await generateSingleQuizProblem();
            } else {
                // 九九モードOFF
                console.log('Quiz mode OFF - resetting');
                currentQuizIndex = 0;
                currentQuizAnswer = null;
                if (isContinuousVoiceMode) {
                    stopContinuousVoiceMode();
                }
            }
        });

        // 1問の九九問題を生成
        async function generateSingleQuizProblem() {
            if (!isQuizMode) {
                console.log('Quiz mode is off, skipping problem generation');
                return;
            }
            
            try {
                console.log('Generating quiz problem...');
                const response = await fetch('/api/multiplication-quiz', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        count: 1,  // 1問だけ生成
                        min_num: 1,
                        max_num: 9
                    })
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();
                console.log('Quiz data received:', data);
                
                if (data.success && data.problems && data.problems.length > 0) {
                    showQuizProblem(data.problems[0]);
                } else {
                    console.error('Invalid quiz data:', data);
                    addMessage('問題の生成に失敗しました。', false);
                }
            } catch (error) {
                console.error('Quiz generation error:', error);
                addMessage('問題の生成中にエラーが発生しました: ' + error.message, false);
            }
        }

        // 問題を表示
        function showQuizProblem(problem) {
            if (!isQuizMode) {
                console.log('Quiz mode is off, skipping problem display');
                return;
            }
            
            currentQuizIndex++;
            console.log(`Showing quiz problem #${currentQuizIndex}:`, problem);
            
            // 日本語での問題文を作成
            const problemMessage = `${problem.num1}かける${problem.num2}は?`;
            const displayMessage = `${problem.question} = ?`;
            
            // 問題メッセージを追加
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message assistant';
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            
            const quizContainer = document.createElement('div');
            quizContainer.className = 'quiz-container';
            
            // 連続音声モードの場合は入力欄とボタンを非表示
            if (isContinuousVoiceMode) {
                quizContainer.innerHTML = `
                    <div class="quiz-problem">${displayMessage}</div>
                    <div class="quiz-result" id="quizResult${currentQuizIndex}"></div>
                `;
            } else {
                quizContainer.innerHTML = `
                    <div class="quiz-problem">${displayMessage}</div>
                    <div class="quiz-controls">
                        <input type="number" class="quiz-input" id="quizInput${currentQuizIndex}" placeholder="答え">
                        <button onclick="checkQuizAnswer(${currentQuizIndex}, ${problem.answer})" class="quiz-answer-btn">回答</button>
                    </div>
                    <div class="quiz-result" id="quizResult${currentQuizIndex}"></div>
                `;
            }
            
            contentDiv.appendChild(quizContainer);
            messageDiv.appendChild(contentDiv);
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
            
            // 現在の問題の正解を保存
            currentQuizAnswer = problem.answer;
            
            // 通常モードの場合のみ入力設定
            if (!isContinuousVoiceMode) {
                setTimeout(() => {
                    const inputElement = document.getElementById(`quizInput${currentQuizIndex}`);
                    if (inputElement) {
                        inputElement.focus();
                        inputElement.addEventListener('keypress', (e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                checkQuizAnswer(currentQuizIndex, problem.answer);
                            }
                        });
                    }
                }, 100);
            }
            
            // 問題を音声で読み上げ
            setTimeout(() => {
                // 連続音声モードの場合、読み上げ完了後に音声認識を開始
                if (isContinuousVoiceMode) {
                    speakText(problemMessage, () => {
                        // TTS読み上げ完了後に音声認識を開始
                        console.log('TTS completed, starting voice recognition');
                        startQuizVoiceRecognition();
                    });
                } else {
                    // 通常モードは読み上げのみ
                    speakText(problemMessage);
                }
            }, 300);
        }

        // 九九用の音声認識を開始
        function startQuizVoiceRecognition() {
            if (!quizVoiceRecognition) {
                if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                    quizVoiceRecognition = new SpeechRecognition();
                    quizVoiceRecognition.lang = 'ja-JP';
                    quizVoiceRecognition.continuous = false;
                    quizVoiceRecognition.interimResults = false;
                    
                    quizVoiceRecognition.onresult = (event) => {
                        const transcript = event.results[0][0].transcript;
                        console.log('Quiz voice input:', transcript);
                        
                        // 音声テキストから数字を抽出
                        const extractedNumber = extractNumberFromSpeech(transcript);
                        
                        if (extractedNumber !== null) {
                            // 自動的に回答をチェック
                            checkQuizAnswerByVoice(extractedNumber);
                        } else {
                            console.log('数字が認識できませんでした:', transcript);
                            // 再度音声認識を開始
                            setTimeout(() => {
                                if (isContinuousVoiceMode && isQuizMode) {
                                    startQuizVoiceRecognition();
                                }
                            }, 500);
                        }
                    };
                    
                    quizVoiceRecognition.onerror = (event) => {
                        console.error('Quiz voice error:', event.error);
                        // エラー時も再試行
                        setTimeout(() => {
                            if (isContinuousVoiceMode && isQuizMode) {
                                startQuizVoiceRecognition();
                            }
                        }, 500);
                    };
                    
                    quizVoiceRecognition.onend = () => {
                        // 連続音声モード中は自動で再開しない（onresultで制御）
                    };
                }
            }
            
            if (quizVoiceRecognition && isContinuousVoiceMode) {
                try {
                    quizVoiceRecognition.start();
                    console.log('Quiz voice recognition started');
                } catch (error) {
                    console.error('Failed to start recognition:', error);
                }
            }
        }

        // 音声から数字を抽出
        function extractNumberFromSpeech(transcript) {
            const transcript_lower = transcript.toLowerCase();
            
            // アラビア数字をチェック
            const numbers = transcript.match(/\d+/g);
            if (numbers && numbers.length > 0) {
                return numbers[0];
            }
            
            // 2桁の数字を先にチェック（10-81）
            const tensMap = {
                'じゅう': 10, '十': 10,
                'にじゅう': 20, '二十': 20,
                'さんじゅう': 30, '三十': 30,
                'よんじゅう': 40, 'しじゅう': 40, '四十': 40,
                'ごじゅう': 50, '五十': 50,
                'ろくじゅう': 60, '六十': 60,
                'ななじゅう': 70, 'しちじゅう': 70, '七十': 70,
                'はちじゅう': 80, '八十': 80
            };
            
            for (const [key, value] of Object.entries(tensMap)) {
                if (transcript_lower.includes(key)) {
                    return String(value);
                }
            }
            
            // 1桁の数字をチェック
            const numberMap = {
                '零': '0', 'れい': '0', 'ゼロ': '0', 'ぜろ': '0',
                '一': '1', 'いち': '1',
                '二': '2', 'に': '2',
                '三': '3', 'さん': '3',
                '四': '4', 'し': '4', 'よん': '4',
                '五': '5', 'ご': '5',
                '六': '6', 'ろく': '6',
                '七': '7', 'しち': '7', 'なな': '7',
                '八': '8', 'はち': '8',
                '九': '9', 'きゅう': '9', 'く': '9'
            };
            
            for (const [key, value] of Object.entries(numberMap)) {
                if (transcript_lower.includes(key)) {
                    return value;
                }
            }
            
            return null;
        }

        // 音声による回答チェック
        function checkQuizAnswerByVoice(userAnswer) {
            const result = document.getElementById(`quizResult${currentQuizIndex}`);
            
            if (!result) return;
            
            const answerNum = parseInt(userAnswer);
            console.log(`Voice answer: ${answerNum}, correct: ${currentQuizAnswer}`);
            
            if (answerNum === currentQuizAnswer) {
                result.textContent = '正解！🎉';
                result.className = 'quiz-result correct';
                playCorrectSound();
                
                // 0.8秒後に次の問題を自動生成
                setTimeout(async () => {
                    if (isQuizMode && isContinuousVoiceMode) {
                        await generateSingleQuizProblem();
                    }
                }, 800);
            } else {
                result.textContent = `不正解。正解は ${currentQuizAnswer} です。`;
                result.className = 'quiz-result incorrect';
                playIncorrectSound();
                
                // 1秒後に次の問題へ
                setTimeout(async () => {
                    if (isQuizMode && isContinuousVoiceMode) {
                        await generateSingleQuizProblem();
                    }
                }, 1000);
            }
        }

        // 連続音声モードを開始
        function startContinuousVoiceMode() {
            isContinuousVoiceMode = true;
            micButton.classList.add('recording');
            micButton.textContent = '🔴';
            micButton.title = '連続音声モード中（クリックで停止）';
            messageInput.placeholder = '連続音声モード中...';
            console.log('Continuous voice mode started');
        }

        // 連続音声モードを停止
        function stopContinuousVoiceMode() {
            isContinuousVoiceMode = false;
            if (quizVoiceRecognition) {
                try {
                    quizVoiceRecognition.stop();
                } catch (error) {
                    console.log('Recognition already stopped');
                }
            }
            micButton.classList.remove('recording');
            micButton.textContent = '🎤';
            micButton.title = 'マイク入力';
            messageInput.placeholder = '九九モード中（下部の入力は使用できません）';
            console.log('Continuous voice mode stopped');
        }

        // 九九の答えをチェック
        window.checkQuizAnswer = async function(problemIndex, correctAnswer) {
            console.log(`Checking answer for problem #${problemIndex}, correct answer: ${correctAnswer}`);
            
            const input = document.getElementById(`quizInput${problemIndex}`);
            const result = document.getElementById(`quizResult${problemIndex}`);
            
            if (!input) {
                console.error(`Input element not found for problem #${problemIndex}`);
                return;
            }
            
            if (input.disabled) {
                console.log('Input already disabled, skipping');
                return;
            }
            
            const userAnswer = parseInt(input.value);
            
            if (isNaN(userAnswer)) {
                result.textContent = '数字を入力してください';
                result.className = 'quiz-result';
                return;
            }
            
            input.disabled = true;
            console.log(`User answer: ${userAnswer}, correct: ${userAnswer === correctAnswer}`);
            
            if (userAnswer === correctAnswer) {
                result.textContent = '正解！🎉';
                result.className = 'quiz-result correct';
                
                // 正解の効果音を再生
                playCorrectSound();
                
                // 音声モードではない場合のみ音声で正解を伝える
                if (!isVoiceMode) {
                    speakText('正解です');
                }
                
                // 音声モードの場合は0.8秒、通常は1.5秒後に次の問題を生成
                const nextDelay = isVoiceMode ? 800 : 1500;
                setTimeout(async () => {
                    console.log('Attempting to generate next problem (correct answer)...');
                    if (isQuizMode) {
                        await generateSingleQuizProblem();
                    } else {
                        console.log('Quiz mode was turned off');
                    }
                }, nextDelay);
            } else {
                result.textContent = `不正解。正解は ${correctAnswer} です。`;
                result.className = 'quiz-result incorrect';
                
                // 不正解の効果音を再生
                playIncorrectSound();
                
                // 音声モードではない場合のみ音声で不正解を伝える
                if (!isVoiceMode) {
                    speakText(`不正解です。正解は ${correctAnswer} です`);
                }
                
                // 音声モードの場合は1秒、通常は2秒後に次の問題へ
                const nextDelay = isVoiceMode ? 1000 : 2000;
                setTimeout(async () => {
                    console.log('Attempting to generate next problem (incorrect answer)...');
                    if (isQuizMode) {
                        await generateSingleQuizProblem();
                    } else {
                        console.log('Quiz mode was turned off');
                    }
                }, nextDelay);
            }
        };

        // テキストを音声で読み上げ（音声モード用）
        function speakText(text, onComplete) {
            speakTextWithTTS(text, null, onComplete);
        }

        // 正解の効果音を再生
        function playCorrectSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            // 明るい上昇音（ピンポン）
            oscillator.frequency.setValueAtTime(523.25, audioContext.currentTime); // C5
            oscillator.frequency.setValueAtTime(659.25, audioContext.currentTime + 0.1); // E5
            oscillator.frequency.setValueAtTime(783.99, audioContext.currentTime + 0.2); // G5
            
            oscillator.type = 'sine';
            gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        }

        // 不正解の効果音を再生
        function playIncorrectSound() {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            // 低い下降音（ブー）
            oscillator.frequency.setValueAtTime(329.63, audioContext.currentTime); // E4
            oscillator.frequency.exponentialRampToValueAtTime(246.94, audioContext.currentTime + 0.3); // B3
            
            oscillator.type = 'sawtooth';
            gainNode.gain.setValueAtTime(0.2, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);
            
            oscillator.start(audioContext.currentTime);
            oscillator.stop(audioContext.currentTime + 0.3);
        }

        // タイピングインジケーターを表示
        function showTypingIndicator() {
            const typingDiv = document.createElement('div');
            typingDiv.className = 'message assistant';
            typingDiv.id = 'typingIndicator';
            
            const indicator = document.createElement('div');
            indicator.className = 'typing-indicator active';
            indicator.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';
            
            typingDiv.appendChild(indicator);
            chatMessages.appendChild(typingDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // タイピングインジケーターを非表示
        function hideTypingIndicator() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.remove();
            }
        }

        // ファイル選択処理
        fileButton.addEventListener('click', () => {
            fileInput.click();
        });

        fileInput.addEventListener('change', (e) => {
            handleFiles(Array.from(e.target.files));
        });

        // ファイルを処理する共通関数
        function handleFiles(files) {
            files.forEach(file => {
                // ファイルサイズチェック（10MB制限）
                if (file.size > 10 * 1024 * 1024) {
                    alert(`ファイル "${file.name}" は10MBを超えています。`);
                    return;
                }
                
                // 重複チェック
                if (!selectedFiles.find(f => f.name === file.name && f.size === file.size)) {
                    selectedFiles.push(file);
                }
            });
            updateFilePreview();
        }

        // ドラッグ&ドロップイベント
        let dragCounter = 0;

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        // 画面全体でドラッグオーバー時
        document.body.addEventListener('dragenter', (e) => {
            preventDefaults(e);
            dragCounter++;
            if (dragCounter === 1) {
                chatContainer.classList.add('drag-over');
                dropOverlay.classList.add('active');
            }
        }, false);

        document.body.addEventListener('dragover', (e) => {
            preventDefaults(e);
            e.dataTransfer.dropEffect = 'copy';
        }, false);

        document.body.addEventListener('dragleave', (e) => {
            preventDefaults(e);
            dragCounter--;
            if (dragCounter === 0) {
                chatContainer.classList.remove('drag-over');
                dropOverlay.classList.remove('active');
            }
        }, false);

        // ドロップ処理（画面全体）
        document.body.addEventListener('drop', (e) => {
            preventDefaults(e);
            dragCounter = 0;
            chatContainer.classList.remove('drag-over');
            dropOverlay.classList.remove('active');
            
            const dt = e.dataTransfer;
            const files = Array.from(dt.files);
            
            if (files.length > 0) {
                handleFiles(files);
            }
        }, false);

        // チャットコンテナ内でのドラッグイベント（重複防止のため）
        chatContainer.addEventListener('dragenter', (e) => {
            preventDefaults(e);
        }, false);

        chatContainer.addEventListener('dragover', (e) => {
            preventDefaults(e);
            e.dataTransfer.dropEffect = 'copy';
        }, false);

        chatContainer.addEventListener('drop', (e) => {
            preventDefaults(e);
            dragCounter = 0;
            chatContainer.classList.remove('drag-over');
            dropOverlay.classList.remove('active');
            
            const dt = e.dataTransfer;
            const files = Array.from(dt.files);
            
            if (files.length > 0) {
                handleFiles(files);
            }
        }, false);

        // ファイルプレビューを更新
        function updateFilePreview() {
            filePreview.innerHTML = '';
            if (selectedFiles.length === 0) {
                filePreview.style.display = 'none';
                return;
            }
            
            filePreview.style.display = 'flex';
            selectedFiles.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'file-preview-item';
                
                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.className = 'file-preview-image';
                    img.src = URL.createObjectURL(file);
                    item.appendChild(img);
                } else {
                    const icon = document.createElement('div');
                    icon.style.cssText = 'width: 100px; height: 100px; background: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 40px;';
                    icon.textContent = '📄';
                    item.appendChild(icon);
                }
                
                const name = document.createElement('div');
                name.className = 'file-preview-name';
                name.textContent = file.name;
                item.appendChild(name);
                
                const removeBtn = document.createElement('button');
                removeBtn.className = 'file-preview-remove';
                removeBtn.textContent = '×';
                removeBtn.onclick = () => {
                    selectedFiles.splice(index, 1);
                    updateFilePreview();
                    fileInput.value = '';
                };
                item.appendChild(removeBtn);
                
                filePreview.appendChild(item);
            });
        }

        // メッセージ送信
        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            // 九九モードがONの場合は通常のチャット送信を無効化
            if (isQuizMode) {
                console.log('Quiz mode is active, chat submission disabled');
                return;
            }
            
            const message = messageInput.value.trim();
            if (!message && selectedFiles.length === 0) return;

            // ユーザーメッセージを表示（ファイルがある場合はファイル情報も表示）
            let displayMessage = message || '';
            if (selectedFiles.length > 0) {
                displayMessage += (displayMessage ? '\n' : '') + `📎 ${selectedFiles.length}個のファイルを添付`;
            }
            addMessage(displayMessage, true);
            
            // ファイルがある場合は画像を表示
            if (selectedFiles.length > 0) {
                const lastMessage = chatMessages.lastElementChild;
                if (lastMessage) {
                    selectedFiles.forEach(file => {
                        if (file.type.startsWith('image/')) {
                            const attachmentDiv = document.createElement('div');
                            attachmentDiv.className = 'message-attachment';
                            const img = document.createElement('img');
                            img.src = URL.createObjectURL(file);
                            attachmentDiv.appendChild(img);
                            lastMessage.querySelector('.message-content').appendChild(attachmentDiv);
                        }
                    });
                }
            }
            
            messageInput.value = '';
            sendButton.disabled = true;

            // タイピングインジケーターを表示
            showTypingIndicator();

            try {
                const formData = new FormData();
                formData.append('message', message || '');
                formData.append('session_id', sessionId || '');
                
                // conversation_historyを配列として送信
                const history = conversationHistory.slice(0, -1);
                history.forEach((item, index) => {
                    formData.append(`conversation_history[${index}][role]`, item.role);
                    formData.append(`conversation_history[${index}][content]`, item.content);
                });
                
                selectedFiles.forEach(file => {
                    formData.append('attachments[]', file);
                });

                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const response = await fetch('/api/chat', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                // レスポンスのステータスを確認
                if (!response.ok) {
                    const errorText = await response.text();
                    let errorData;
                    try {
                        errorData = JSON.parse(errorText);
                    } catch (e) {
                        // HTMLが返ってきた場合（502エラーなど）
                        if (errorText.includes('<!DOCTYPE') || errorText.includes('<html>')) {
                            errorData = { 
                                error: `サーバーエラー (${response.status})。サーバーが正しく応答していません。` 
                            };
                        } else {
                            errorData = { error: errorText || `HTTP ${response.status} エラー` };
                        }
                    }
                    hideTypingIndicator();
                    addMessage('エラー: ' + (errorData.error || `サーバーエラー (${response.status})`), false);
                    console.error('Server error:', errorData);
                    console.error('Response text:', errorText.substring(0, 200));
                    return;
                }

                // レスポンスがJSONかどうかを確認
                const contentType = response.headers.get('content-type');
                let data;
                try {
                    if (contentType && contentType.includes('application/json')) {
                        data = await response.json();
                    } else {
                        const text = await response.text();
                        // HTMLが返ってきた場合
                        if (text.includes('<!DOCTYPE') || text.includes('<html>')) {
                            throw new Error('サーバーがHTMLを返しました。JSONが期待されていました。');
                        }
                        // JSONとして解析を試みる
                        data = JSON.parse(text);
                    }
                } catch (parseError) {
                    hideTypingIndicator();
                    addMessage('エラー: サーバーからの応答を解析できませんでした。しばらく待ってから再度お試しください。', false);
                    console.error('JSON parse error:', parseError);
                    console.error('Response content-type:', contentType);
                    return;
                }
                
                hideTypingIndicator();

                if (data.success) {
                    addMessage(data.response, false);
                    // セッションIDを保存
                    if (data.session_id) {
                        sessionId = data.session_id;
                        localStorage.setItem('session_id', sessionId);
                    }
                    // ファイルをクリア
                    selectedFiles = [];
                    updateFilePreview();
                    fileInput.value = '';
                } else {
                    addMessage('エラー: ' + (data.error || '応答の取得に失敗しました'), false);
                    console.error('API error:', data);
                }
            } catch (error) {
                hideTypingIndicator();
                let errorMessage = 'エラー: 通信に失敗しました。';
                
                if (error.name === 'TypeError' && error.message.includes('fetch')) {
                    errorMessage += ' ネットワーク接続を確認してください。';
                } else if (error.message) {
                    errorMessage += ' (' + error.message + ')';
                }
                
                addMessage(errorMessage + ' もう一度お試しください。', false);
                console.error('Network error:', error);
                console.error('Error details:', {
                    message: error.message,
                    stack: error.stack,
                    name: error.name
                });
            } finally {
                sendButton.disabled = false;
                messageInput.focus();
            }
        });

        // Enterキーで送信（Shift+Enterで改行は実装していません）
        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                // 録音中なら停止
                if (isRecording) {
                    stopRecording();
                }
                chatForm.dispatchEvent(new Event('submit'));
            }
        });

        // フォーカスが外れたら録音を停止
        messageInput.addEventListener('blur', () => {
            if (isRecording) {
                stopRecording();
            }
        });
    </script>
</body>
</html>


