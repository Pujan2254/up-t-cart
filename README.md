# UP-Tカート（ヘッドレス自社カート）

YouTube番組「令和の虎（Tiger Funding）」で認定された商品を販売するためのヘッドレスEコマースプラットフォーム。

## 概要

- **フロントエンド**: React + Vite + TypeScript
- **バックエンド**: Laravel 11 (PHP 8.3) REST API
- **データベース**: MySQL 8.0
- **キャッシュ/キュー**: Redis
- **決済**: GMOペイメントゲートウェイ（GMOPG）
- **計測**: GA4 + GTM Server-Side
- **ホスティング（初期）**: Firebase Hosting（フロント）+ Cloud Run（API）

## 主要機能

### MVP機能
- ✅ マルチテナント商品管理（事業者ごとに独立）
- ✅ バリエーション・在庫管理（悲観ロック対応）
- ✅ 受注管理（ステータス遷移、通知）
- ✅ GMOPGトークン型決済（カード情報非保持）
- ✅ クーポン・プロモーション
- ✅ クロスドメイン計測（GA4/GTM-SS）
- ✅ CMP対応（同意管理）
- ✅ 監査ログ（HMAC署名付き）
- ✅ RBAC権限管理（SuperAdmin / TenantAdmin / Editor / Viewer）

### 将来対応予定
- 複数決済手段（コンビニ決済、銀行振込）
- 多言語・多通貨対応
- モバイルアプリ（React Native）
- AWS移行（RDS、ECS、CloudFront）

## システム要件

- **Docker Desktop** 20.10以上
- **Node.js** 20以上（ローカル開発時）
- **PHP** 8.3以上（ローカル開発時）
- **Composer** 2.x
- **Make**（オプション、Makefileコマンド使用時）

## クイックスタート（Docker）

### 1. リポジトリクローン
```bash
git clone https://github.com/your-org/up-t-cart.git
cd up-t-cart
```

### 2. 環境変数設定
```bash
# Backend
cp backend/.env.example backend/.env
# Frontend
cp frontend/.env.example frontend/.env
```

### 3. 起動（全自動セットアップ）
```bash
make install
# または
docker-compose up -d
docker-compose exec api php artisan migrate:fresh --seed
```

### 4. アクセス
- **フロントエンド**: http://localhost:5173
- **API**: http://localhost:8080
- **Mailpit（メールテスト）**: http://localhost:8025
- **MySQL**: localhost:3306

### 5. デフォルトログイン情報
- **SuperAdmin**
  - Email: `admin@up-t.example.com`
  - Password: `password`

- **TenantAdmin（各事業者）**
  - Email: `admin@{merchant-slug}.example.com`
  - Password: `password`

## 開発コマンド一覧

### Makefileコマンド
```bash
make help          # コマンド一覧表示
make up            # コンテナ起動
make down          # コンテナ停止
make build         # コンテナビルド
make migrate       # マイグレーション実行
make fresh         # DB初期化 + シーディング
make test          # PHPUnitテスト実行
make pint          # コードフォーマット（Laravel Pint）
make logs          # ログ表示
make shell         # APIコンテナにシェルアクセス
```

### 手動コマンド（Docker Compose）
```bash
# コンテナ起動
docker-compose up -d

# Laravel マイグレーション
docker-compose exec api php artisan migrate

# シーディング
docker-compose exec api php artisan db:seed

# テスト実行
docker-compose exec api php artisan test

# フロントエンド依存関係インストール
cd frontend && npm install

# フロントエンド開発サーバー起動
cd frontend && npm run dev
```

## ディレクトリ構成

```
up-t-cart/
├── backend/                # Laravel API
│   ├── app/
│   │   ├── Http/Controllers/
│   │   ├── Models/
│   │   ├── Services/
│   │   │   ├── Payment/GMOPGClient.php
│   │   │   ├── InventoryService.php
│   │   │   ├── OrderService.php
│   │   │   ├── AuditService.php
│   │   │   └── MeasurementService.php
│   │   └── Policies/
│   ├── database/
│   │   ├── migrations/
│   │   ├── factories/
│   │   └── seeders/
│   ├── routes/api.php
│   ├── config/services.php
│   ├── composer.json
│   └── Dockerfile
│
├── frontend/               # React SPA
│   ├── src/
│   │   ├── pages/
│   │   ├── components/
│   │   ├── store/
│   │   ├── lib/api.ts
│   │   └── main.tsx
│   ├── package.json
│   ├── vite.config.ts
│   └── Dockerfile
│
├── docs/                   # ドキュメント
│   ├── openapi.yaml        # API仕様書（OpenAPI 3.1）
│   ├── architecture.md     # アーキテクチャ図
│   ├── er-diagram.md       # ER図
│   └── utm-cmp-spec.md     # 計測・CMP仕様
│
├── ops/                    # インフラ・CI/CD
│   ├── terraform/          # IaC（GCP/AWS）
│   │   ├── gcp/
│   │   └── aws/
│   ├── gcp/
│   │   └── cloudbuild.yaml
│   └── firebase/
│       └── firebase.json
│
├── docker-compose.yml      # Docker開発環境
├── Makefile                # 開発コマンド集約
└── README.md
```

## API仕様

OpenAPI 3.1仕様書: [`docs/openapi.yaml`](docs/openapi.yaml)

主要エンドポイント:
- `POST /v1/auth/login` - ログイン
- `GET /v1/products` - 商品一覧取得
- `POST /v1/orders` - 注文作成
- `POST /v1/payments/intent` - 決済Intent作成
- `POST /v1/payments/{id}/capture` - 決済実行
- `POST /v1/webhooks/gmopg` - GMOPG Webhook受信

詳細は[OpenAPI仕様書](docs/openapi.yaml)を参照してください。

## データベース

### マイグレーション実行
```bash
docker-compose exec api php artisan migrate
```

### ER図
詳細なER図は[`docs/er-diagram.md`](docs/er-diagram.md)を参照してください。

主要テーブル:
- `merchants` - テナント（事業者）
- `products` - 商品
- `variants` - バリエーション（SKU）
- `inventory_items` - 在庫
- `orders` - 注文
- `payments` - 決済
- `audit_logs` - 監査ログ

## 決済フロー（GMOPG）

1. **Intent作成**: フロントエンドが `/payments/intent` を呼び出し、GMOPGのAccess ID/Passを取得
2. **トークン化**: GMOPGのトークン取得URLでカード情報を入力→トークン取得（カード番号は自サーバーに送信されない）
3. **決済実行**: トークンを `/payments/{id}/capture` に送信→GMOPG決済実行
4. **Webhook**: GMOPGから結果通知→注文ステータス更新→在庫確定→計測イベント送信

詳細は [`docs/payment-flow.md`](docs/payment-flow.md) を参照してください。

## 計測・プライバシー

### GA4イベント
- `view_item` - 商品詳細表示
- `select_item` - CTA（購入ボタン）クリック
- `begin_checkout` - チェックアウト開始
- `purchase` - 購入完了

### UTM命名規約
```
utm_source: youtube / line / organic / referral
utm_medium: video / post / cpc / affiliate
utm_campaign: YYYYMM_企画名_#放送回
utm_content: クリエイティブID / MC名
```

### CMP（Consent Management Platform）
- OneTrust / Cookiebot 等を使用
- 同意/撤回ログを `audit_logs` に記録
- DNT/拒否時は匿名・集約指標にフォールバック

詳細は [`docs/utm-cmp-spec.md`](docs/utm-cmp-spec.md) を参照してください。

## テスト

### バックエンド（PHPUnit）
```bash
docker-compose exec api php artisan test
```

### フロントエンド（Vitest）
```bash
cd frontend && npm test
```

### E2Eテスト
TBD（Playwright / Cypress検討中）

## デプロイ

### GCP（初期環境）

#### 前提条件
- GCP プロジェクト作成済み
- `gcloud` CLI インストール・認証済み
- Firebase プロジェクト設定済み

#### API（Cloud Run）
```bash
make deploy-api-staging
```

#### フロントエンド（Firebase Hosting）
```bash
make deploy-frontend-staging
```

### AWS移行計画
詳細は [`docs/aws-migration-plan.md`](docs/aws-migration-plan.md) を参照してください。

## トラブルシューティング

### ポート競合エラー
```bash
# 使用中ポートを確認
lsof -i :8080
lsof -i :3306

# コンテナ再起動
make down && make up
```

### マイグレーションエラー
```bash
# マイグレーションリセット
make fresh
```

### フロントエンドのAPIアクセスエラー
`.env` の `VITE_API_URL` を確認してください:
```env
VITE_API_URL=http://localhost:8080/v1
```

## ライセンス

Proprietary - All Rights Reserved

## 連絡先

- 開発チーム: dev@up-t.example.com
- 問い合わせ: https://github.com/your-org/up-t-cart/issues
