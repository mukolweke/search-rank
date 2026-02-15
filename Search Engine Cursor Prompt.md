# Cursor AI Prompt: SearchRank - Multi-Algorithm Search Engine

## Project Overview
Build a Laravel 11 + Vue 3 search engine application that allows users to compare different ranking algorithms (TF-IDF and BM25) on text datasets. This is an educational project to demonstrate understanding of search algorithms and data structures.

## Project Name: SearchRank

## Tech Stack Requirements
- **Backend**: Laravel 11 with PHP 8.4
- **Frontend**: Vue 3 (Composition API) with Vite
- **Node**: v24.x
- **Database**: MySQL 8.0+
- **Styling**: Tailwind CSS
- **API**: RESTful JSON API

## Project Structure

### Phase 1: Initial Setup & TF-IDF Implementation

#### Step 1: Laravel Project Setup
```bash
# Create the project
composer create-project laravel/laravel search-rank
cd search-rank

# Configure for PHP 8.4 and set up database
# Update .env file with MySQL credentials
```

**Database Schema:**

1. **documents table**
   - id (bigint, primary key)
   - title (string, 255)
   - content (text)
   - word_count (integer)
   - created_at, updated_at

2. **terms table**
   - id (bigint, primary key)
   - term (string, 100, unique, indexed)
   - document_frequency (integer) - number of docs containing this term
   - created_at, updated_at

3. **term_frequencies table** (inverted index)
   - id (bigint, primary key)
   - document_id (bigint, foreign key)
   - term_id (bigint, foreign key)
   - frequency (integer) - raw count in document
   - tf_score (decimal 10,6) - normalized term frequency
   - created_at, updated_at
   - Composite index on (term_id, document_id)
   - Index on document_id

4. **search_logs table**
   - id (bigint, primary key)
   - query (string, 255)
   - algorithm (enum: 'tfidf', 'bm25')
   - results_count (integer)
   - execution_time_ms (decimal 8,2)
   - created_at

#### Step 2: Create Models and Migrations

**Models needed:**
- `Document` model with relationships
- `Term` model
- `TermFrequency` model
- `SearchLog` model

**Key relationships:**
- Document hasMany TermFrequencies
- Term hasMany TermFrequencies
- TermFrequency belongsTo Document and Term

#### Step 3: Build Document Processing Service

Create `app/Services/DocumentProcessor.php`:

**Methods:**
```php
public function processDocument(string $title, string $content): Document
{
    // 1. Create document record
    // 2. Tokenize content (lowercase, remove punctuation, split on whitespace)
    // 3. Remove stop words (the, is, at, which, on, etc.)
    // 4. Calculate term frequencies
    // 5. Update inverted index
    // 6. Return document
}

private function tokenize(string $text): array
{
    // Convert to lowercase
    // Remove special characters except spaces
    // Split into words
    // Remove stop words
    // Return array of terms
}

private function updateInvertedIndex(Document $document, array $terms): void
{
    // For each unique term:
    //   - Find or create Term record
    //   - Create TermFrequency record
    //   - Update document_frequency in Terms table
}
```

#### Step 4: Implement TF-IDF Search Service

Create `app/Services/Search/TfIdfSearch.php`:

**Algorithm implementation:**
```php
public function search(string $query, int $limit = 10): array
{
    // 1. Tokenize query
    // 2. For each query term, find matching documents
    // 3. Calculate TF-IDF scores for each document
    // 4. Aggregate scores for multi-term queries
    // 5. Sort by score descending
    // 6. Return top N results with scores
}

private function calculateTfIdf(int $termId, int $documentId): float
{
    // TF = (term frequency in doc) / (total terms in doc)
    // IDF = log(total documents / documents containing term)
    // TF-IDF = TF * IDF
    // Return score
}

private function getTotalDocuments(): int
{
    // Count all documents in database
}
```

#### Step 5: API Endpoints

**Routes in `routes/api.php`:**

```php
// Document management
POST   /api/documents              - Upload/create document
GET    /api/documents              - List all documents
GET    /api/documents/{id}         - Get single document
DELETE /api/documents/{id}         - Delete document
POST   /api/documents/bulk-upload  - Upload multiple documents from file

// Search
POST   /api/search                 - Execute search
  Body: { query: string, algorithm: 'tfidf'|'bm25', limit: number }
  
// Statistics
GET    /api/stats                  - Get index statistics
  Returns: { total_documents, total_terms, avg_doc_length, recent_searches }
```

**Controllers:**
- `DocumentController` - CRUD operations
- `SearchController` - Search execution
- `StatsController` - Statistics and analytics

#### Step 6: Vue 3 Frontend Setup

**Install Vue 3 with Vite:**
```bash
npm install
npm install vue@3 @vitejs/plugin-vue
npm install -D tailwindcss postcss autoprefixer
npm install axios pinia vue-router
npx tailwindcss init -p
```

**Vue Components Structure:**

1. **MainLayout.vue** - App shell with navigation
2. **DocumentManager.vue** - Upload and manage documents
   - File upload (single or bulk)
   - Document list with delete option
   - Document preview
   
3. **SearchInterface.vue** - Main search UI
   - Search input box
   - Algorithm selector (radio buttons: TF-IDF, BM25)
   - Results display with:
     - Document title
     - Relevance score
     - Content snippet with highlighted query terms
     - Execution time
   
4. **ComparisonView.vue** - Side-by-side algorithm comparison
   - Single query, both algorithms run simultaneously
   - Results displayed in two columns
   - Visual comparison of scores
   
5. **Statistics.vue** - Index stats dashboard
   - Total documents count
   - Total unique terms
   - Average document length
   - Search history table

**Pinia Store (`stores/search.js`):**
```javascript
export const useSearchStore = defineStore('search', {
  state: () => ({
    documents: [],
    searchResults: [],
    searchQuery: '',
    selectedAlgorithm: 'tfidf',
    isSearching: false,
    stats: null
  }),
  actions: {
    async uploadDocument(formData) {},
    async fetchDocuments() {},
    async deleteDocument(id) {},
    async executeSearch(query, algorithm) {},
    async fetchStats() {}
  }
})
```

#### Step 7: UI/UX Design Requirements

**Color Scheme:**
- Primary: Indigo-600
- Secondary: Slate-700
- Success: Green-500
- Warning: Amber-500

**Key Features:**
- Responsive design (mobile-friendly)
- Loading states for all async operations
- Error handling with toast notifications
- Search results highlighting matching terms
- Smooth transitions and animations
- Clear visual feedback for algorithm selection

---

### Phase 2: BM25 Implementation (Week 2-3)

#### Step 1: Extend Database Schema

**Add to documents table:**
- `length_normalized` (decimal 8,4) - for BM25 calculations

**Add parameters table:**
```sql
CREATE TABLE algorithm_parameters (
    id BIGINT PRIMARY KEY,
    algorithm ENUM('bm25'),
    param_name VARCHAR(50),  -- 'k1' or 'b'
    param_value DECIMAL(5,3),
    description TEXT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

Default BM25 parameters:
- k1 = 1.5 (term frequency saturation)
- b = 0.75 (length normalization)

#### Step 2: Create BM25 Search Service

Create `app/Services/Search/Bm25Search.php`:

```php
private const K1 = 1.5;  // Term frequency saturation parameter
private const B = 0.75;   // Length normalization parameter

public function search(string $query, int $limit = 10): array
{
    // Similar structure to TF-IDF but use BM25 scoring
}

private function calculateBm25(int $termId, int $documentId, float $avgDocLength): float
{
    // Get term frequency in document
    // Get document length
    // Get IDF component
    
    // BM25 = IDF * ((tf * (K1 + 1)) / (tf + K1 * (1 - B + B * (doc_length / avg_doc_length))))
    
    // Return score
}

private function calculateIdf(int $documentFrequency, int $totalDocuments): float
{
    // IDF = log((N - df + 0.5) / (df + 0.5) + 1)
    // where N = total docs, df = docs containing term
}

private function getAverageDocumentLength(): float
{
    // Calculate and cache average document length
}
```

#### Step 3: Add Algorithm Parameter Management

**New endpoints:**
```php
GET    /api/algorithms/parameters     - Get all algorithm parameters
PUT    /api/algorithms/parameters     - Update parameters
  Body: { algorithm: 'bm25', k1: 1.5, b: 0.75 }
```

**Vue Component: `AlgorithmSettings.vue`**
- Sliders for k1 (range: 1.0 - 3.0, step: 0.1)
- Sliders for b (range: 0.0 - 1.0, step: 0.05)
- Real-time parameter updates
- "Reset to defaults" button

#### Step 4: Enhanced Comparison View

Update `ComparisonView.vue` to show:
- Score differences (percentage)
- Ranking position changes
- Visual bar charts comparing scores
- Parameter display for BM25

---

### Phase 3: Advanced Features (Week 3-4)

#### Feature 1: Bulk Document Import

Support uploading:
- Plain text files (.txt)
- CSV files with title, content columns
- JSON files with document arrays

#### Feature 2: Query Suggestions

Implement autocomplete:
- Show previous search queries
- Suggest based on indexed terms
- Fuzzy matching for typos

#### Feature 3: Search Analytics Dashboard

Create `AnalyticsDashboard.vue`:
- Most searched terms (chart)
- Algorithm usage statistics (pie chart)
- Average execution times comparison (bar chart)
- Search trends over time

#### Feature 4: Export Results

Allow exporting search results:
- JSON format
- CSV format
- Include scores and rankings

---

## Development Guidelines for Cursor

### Code Style:
- Use PHP 8.4 features (readonly properties, array_find, etc.)
- Follow PSR-12 coding standards
- Use type hints and return types everywhere
- Vue 3 Composition API with `<script setup>`
- Descriptive variable names

### Testing Strategy:
- Unit tests for search algorithms
- Feature tests for API endpoints
- Test with sample datasets (10-100 documents)

### Performance Considerations:
- Database indexes on term_id, document_id
- Cache average document length
- Limit search results
- Use database transactions for bulk operations

### Sample Dataset:
Use Project Gutenberg books or create sample documents about:
- Programming languages (PHP, JavaScript, Python)
- Web development topics
- Computer science concepts

This will make testing more interesting and relevant.

---

## Expected Deliverables

1. **Fully functional Laravel API** with both algorithms
2. **Vue 3 SPA** with all components
3. **README.md** with:
   - Setup instructions
   - Algorithm explanations
   - API documentation
   - Screenshots
4. **Sample dataset** (at least 20 documents)
5. **Database migrations and seeders**

---

## Implementation Order

**Week 1:**
✅ Laravel setup + database
✅ Document processing service
✅ TF-IDF search implementation
✅ Basic API endpoints
✅ Vue 3 setup with basic search UI

**Week 2:**
✅ BM25 implementation
✅ Algorithm comparison view
✅ Parameter tuning UI
✅ Bulk document upload

**Week 3:**
✅ Search analytics
✅ UI polish and responsiveness
✅ Error handling
✅ Performance optimization

**Week 4:**
✅ Testing and bug fixes
✅ Documentation
✅ Deployment preparation
✅ Code refactoring

---

## Cursor-Specific Instructions

When implementing:
1. Start with backend (models, migrations, services)
2. Test API endpoints with Postman/Thunder Client
3. Build Vue components incrementally
4. Use TypeScript for better type safety (optional but recommended)
5. Implement features one at a time, test before moving on
6. Keep services focused (Single Responsibility Principle)
7. Use Laravel's built-in features (Eloquent, validation, etc.)

## Key Interview Talking Points

After completing this project, you can discuss:
- **Time complexity**: O(n) document scanning vs O(log n) with proper indexing
- **Space complexity**: Inverted index storage trade-offs
- **Algorithm trade-offs**: TF-IDF simplicity vs BM25 accuracy
- **Database optimization**: Index strategies for search
- **Frontend state management**: Pinia for complex state
- **API design**: RESTful principles and pagination

---

## Getting Started with Cursor

Copy this entire prompt and paste it into Cursor, then say:

"Start by creating the Laravel project structure, database migrations, and Document model with the relationships described above. Generate the complete migration files first."

Then proceed step-by-step through each phase!
