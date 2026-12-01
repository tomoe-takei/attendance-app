# 勤怠管理アプリ

## 環境構築

### Dockerのセットアップ

1. リポジトリをクローンする

```bash
git clone https://github.com/tomoe-takei/attendance-app.git
```

2. プロジェクトディレクトリに移動する

```bash
cd attendance-app
```

3. Docker Desktopを起動する

4. Composerの依存パッケージをインストールする

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php82-composer:latest \
    composer install
```

5. 環境設定ファイルを作成する

```bash
cp .env.example .env
```

6. Dockerコンテナを起動する

```bash
./vendor/bin/sail up -d --build
```

### Laravelのセットアップ

1. アプリケーションキーを生成する

```bash
./vendor/bin/sail artisan key:generate
```

2. マイグレーションを実行する

```bash
./vendor/bin/sail artisan migrate
```

3. シーディングを実行する

```bash
./vendor/bin/sail artisan db:seed
```

### フロントエンドのセットアップ

1. npmパッケージをインストールする

```bash
./vendor/bin/sail npm install
```

2. Viteを起動する

```bash
./vendor/bin/sail npm run dev
```

Viteを起動した状態で、ブラウザから http://localhost/login にアクセスしてください。

## 使用技術（実行環境）

- PHP 8.2.36
- Laravel 10.50.3
- MySQL 8.4.11
- Laravel Sail 1.67.0
- Vite 5.4.21
- Docker
- Laravel Fortify
- Blade
- HTML / CSS

## ER図

![ER図](docs/attendance-app-er.png)

## URL

- 一般ユーザーログイン：http://localhost/login
- 管理者ログイン：http://localhost/admin/login
- phpMyAdmin：http://localhost:8080
- Mailpit：http://localhost:8025

## ログイン情報

### 一般ユーザー

| メールアドレス    | パスワード |
| ----------------- | ---------- |
| user1@example.com | password   |
| user2@example.com | password   |

### 管理者

| メールアドレス    | パスワード |
| ----------------- | ---------- |
| user3@example.com | password   |
