FROM php:8.2-fpm

# 必要なパッケージをインストール
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    nginx \
    supervisor \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

# Composerをインストール
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 作業ディレクトリを設定
WORKDIR /var/www/html

# Nginx設定
COPY nginx.conf /etc/nginx/sites-available/default

# ポート80を公開
EXPOSE 80

# Supervisor設定
COPY supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# 起動スクリプト
COPY start.sh /start.sh
RUN chmod +x /start.sh

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]
