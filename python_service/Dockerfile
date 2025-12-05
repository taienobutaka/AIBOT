FROM python:3.11-slim

WORKDIR /app

# 必要なパッケージをインストール
RUN pip install --no-cache-dir \
    fastapi \
    uvicorn \
    langchain \
    langchain-openai \
    langchain-core \
    openai \
    python-dotenv \
    pydantic

# アプリケーションファイルをコピー
COPY . .

# ポート8000を公開
EXPOSE 8000

# アプリケーションを起動
CMD ["uvicorn", "main:app", "--host", "0.0.0.0", "--port", "8000", "--reload"]

