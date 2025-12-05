.PHONY: init up down restart build logs clean migrate storage-link help

# デフォルトターゲット
.DEFAULT_GOAL := help

# 初期セットアップ（初回のみ実行）
init: build up migrate storage-link
	@echo "✅ 初期セットアップが完了しました！"
	@echo "🌐 http://localhost/ にアクセスしてください"
	@echo "📊 phpMyAdmin: http://localhost:8080/"

# Dockerコンテナをビルド
build:
	@echo "🔨 Dockerコンテナをビルドしています..."
	docker-compose build

# Dockerコンテナを起動
up:
	@echo "🚀 Dockerコンテナを起動しています..."
	docker-compose up -d
	@echo "⏳ コンテナの起動を待機しています..."
	@sleep 5

# Dockerコンテナを停止
down:
	@echo "🛑 Dockerコンテナを停止しています..."
	docker-compose down

# Dockerコンテナを再起動
restart: down up
	@echo "🔄 Dockerコンテナを再起動しました"

# ログを表示
logs:
	docker-compose logs -f

# Laravelのログを表示
logs-laravel:
	docker exec aibot_laravel tail -f storage/logs/laravel.log

# Pythonサービスのログを表示
logs-python:
	docker logs -f aibot_python

# データベースマイグレーション
migrate:
	@echo "📊 データベースマイグレーションを実行しています..."
	docker exec aibot_laravel php artisan migrate --force
	@echo "✅ マイグレーション完了"

# ストレージのシンボリックリンク作成
storage-link:
	@echo "🔗 ストレージのシンボリックリンクを作成しています..."
	docker exec aibot_laravel php artisan storage:link || true
	@echo "✅ シンボリックリンク作成完了"

# ストレージの権限設定
storage-permissions:
	@echo "🔐 ストレージの権限を設定しています..."
	docker exec aibot_laravel chmod -R 775 storage bootstrap/cache
	docker exec aibot_laravel chown -R www-data:www-data storage bootstrap/cache
	@echo "✅ 権限設定完了"

# キャッシュクリア
clear-cache:
	@echo "🧹 キャッシュをクリアしています..."
	docker exec aibot_laravel php artisan config:clear
	docker exec aibot_laravel php artisan cache:clear
	docker exec aibot_laravel php artisan view:clear
	@echo "✅ キャッシュクリア完了"

# 完全クリーンアップ（データベースも削除）
clean: down
	@echo "🧹 完全クリーンアップを実行しています..."
	docker-compose down -v
	docker system prune -f
	@echo "✅ クリーンアップ完了"

# Laravelコンテナに入る
shell-laravel:
	docker exec -it aibot_laravel bash

# Pythonコンテナに入る
shell-python:
	docker exec -it aibot_python bash

# MySQLコンテナに入る
shell-mysql:
	docker exec -it aibot_mysql bash

# コンテナの状態を確認
status:
	@echo "📊 コンテナの状態:"
	docker-compose ps

# ヘルプを表示
help:
	@echo "AIBOT - Makefile コマンド一覧"
	@echo ""
	@echo "📦 セットアップ・起動:"
	@echo "  make init              - 初期セットアップ（ビルド、起動、マイグレーション）"
	@echo "  make build             - Dockerコンテナをビルド"
	@echo "  make up                - Dockerコンテナを起動"
	@echo "  make down              - Dockerコンテナを停止"
	@echo "  make restart           - Dockerコンテナを再起動"
	@echo ""
	@echo "📊 データベース:"
	@echo "  make migrate           - データベースマイグレーション実行"
	@echo ""
	@echo "📝 ログ:"
	@echo "  make logs              - すべてのコンテナのログを表示"
	@echo "  make logs-laravel      - Laravelのログを表示"
	@echo "  make logs-python       - Pythonサービスのログを表示"
	@echo ""
	@echo "🔧 メンテナンス:"
	@echo "  make clear-cache       - キャッシュをクリア"
	@echo "  make storage-link      - ストレージのシンボリックリンク作成"
	@echo "  make storage-permissions - ストレージの権限設定"
	@echo "  make clean             - 完全クリーンアップ（データベースも削除）"
	@echo ""
	@echo "💻 シェル:"
	@echo "  make shell-laravel     - Laravelコンテナに入る"
	@echo "  make shell-python      - Pythonコンテナに入る"
	@echo "  make shell-mysql       - MySQLコンテナに入る"
	@echo ""
	@echo "📊 状態確認:"
	@echo "  make status            - コンテナの状態を確認"
	@echo "  make help              - このヘルプを表示"

