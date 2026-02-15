# SearchRank - Multi-Algorithm Search Engine

A Laravel 12 + Vue 3 application that compares TF-IDF and BM25 ranking algorithms on text datasets. Built for educational purposes to demonstrate search algorithms and information retrieval concepts.

## Tech Stack

- **Backend**: Laravel 12, PHP 8.2+
- **Frontend**: Vue 3 (Composition API), Vite, Pinia, Vue Router
- **Styling**: Tailwind CSS
- **Database**: SQLite (default) or MySQL 8.0+

## Setup

### 1. Install dependencies

```bash
composer install
npm install
```

### 2. Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

For MySQL, update `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=search_rank
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Run migrations and seed

```bash
php artisan migrate
php artisan db:seed --class=DocumentSeeder
```

### 4. Build frontend

```bash
npm run build
```

### 5. Start the server

```bash
php artisan serve
```

Visit http://localhost:8000

## Development

Run Laravel and Vite in dev mode:

```bash
npm run dev
# In another terminal:
php artisan serve
```

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/documents` | Create document `{title, content}` |
| GET | `/api/documents` | List all documents |
| GET | `/api/documents/{id}` | Get single document |
| DELETE | `/api/documents/{id}` | Delete document |
| POST | `/api/documents/bulk-upload` | Upload .txt, .csv, .json |
| POST | `/api/search` | Search `{query, algorithm: tfidf|bm25, limit}` |
| GET | `/api/stats` | Index statistics & recent searches |

## Algorithms

### TF-IDF (Implemented)
- **TF** = term frequency / document length
- **IDF** = log(total docs / docs containing term)
- **Score** = TF × IDF

### BM25 (Phase 2)
- Will be implemented in the next phase with tunable k1 and b parameters.

## Project Structure

```
app/
├── Http/Controllers/   DocumentController, SearchController, StatsController
├── Models/             Document, Term, TermFrequency, SearchLog
└── Services/
    ├── DocumentProcessor.php    Tokenization, inverted index
    └── Search/TfIdfSearch.php   TF-IDF search implementation

resources/js/
├── layouts/MainLayout.vue
├── pages/               SearchInterface, DocumentManager, Statistics
├── stores/search.js     Pinia store
└── router/
```

## Week 1 Checklist ✅

- [x] Laravel setup + database
- [x] Document processing service
- [x] TF-IDF search implementation
- [x] Basic API endpoints
- [x] Vue 3 setup with basic search UI
