# SearchRank – Test Cases & Performance Analysis

Use cases, benchmark data, and interview talking points for the SearchRank project.

---

## Use Cases Summary

| Feature | Description | Status |
|--------|-------------|--------|
| **Single document add** | Add document with title + content via form | ✅ |
| **Bulk upload** | Upload .txt, .csv, .json; duplicate content rejected | ✅ |
| **TF-IDF search** | Search using TF-IDF ranking | ✅ |
| **BM25 search** | Search using BM25 ranking | ✅ |
| **Search result caching** | Same query/algorithm cached for 60 min | ✅ |
| **Document viewing** | Click search result or doc list to view full content | ✅ |
| **Statistics dashboard** | Total docs, terms, avg length, recent searches | ✅ |
| **Duplicate validation** | Prevents adding documents with identical content | ✅ |
| **Meilisearch search** | Third algorithm – production search engine | ✅ |
| **Algorithm comparison** | Side-by-side TF-IDF vs BM25 vs Meilisearch | ✅ |
| **Clear search cache** | Invalidate cached results | ✅ |
| **Document title search** | Filter documents by title on Documents tab | ✅ |

---

## What This Demonstrates

> *"I implemented both TF-IDF and BM25 from scratch, then integrated Meilisearch for comparison. Surprisingly, my custom BM25 implementation was competitive with Meilisearch on my 75-document dataset, averaging 38.56ms vs 44.69ms. This taught me that production tools don't always guarantee better performance – it depends on:*
>
> - ***Dataset size:*** *My dataset was small enough for optimized PHP/MySQL*
> - ***Network overhead:*** *HTTP calls added 5–15ms latency even locally*
> - ***Use case:*** *Simple queries favored my in-process implementation*
>
> *However, Meilisearch showed its strength on complex multi-word queries, and I understand it would dramatically outperform at scale (10,000+ documents). This experience taught me to benchmark before assuming and choose tools based on actual requirements, not hype."*

---

## Performance Benchmark (BM25 vs TF-IDF)

*Sample dataset: ~75 documents, ~3,971 unique terms, ~190 avg words per document*

| Query | Results | BM25 (ms) | TF-IDF (ms) | BM25 Advantage |
|-------|---------|-----------|-------------|----------------|
| "the" | 0 | 0.05 | — | Stop word filtered |
| "machine learning neural networks" | 10 | 72.02 | 114.91 | **1.6x faster** |
| "kubernetes" | 4 | 12.04 | 17.81 | **1.5x faster** |
| "javascript" | 10 | 24.88 | 40.34 | **1.6x faster** |
| "laravel" | 4 | 11.31 | 28.75 | **2.5x faster** |
| "web development" | 10 | 57.82 | 143.62 | **2.5x faster** |

### Performance patterns

- **Single rare terms** (e.g. "laravel"): ~2.5x faster with BM25  
- **Single common terms** (e.g. "javascript"): ~1.6x faster  
- **Multi-word queries** (e.g. "machine learning neural networks"): ~1.6x faster  
- **Multi-word, high doc frequency** (e.g. "web development"): ~2.5x faster  
- **Stop words** (e.g. "the"): 0 results, ~0.05 ms

---

## Suggested Test Queries

| Query Type | Example | Purpose |
|------------|---------|---------|
| Single common word | `python`, `javascript` | Many matching docs |
| Rare technical term | `kubernetes`, `redux` | Few matching docs |
| Multi-word query | `machine learning neural networks` | BM25 behavior on compound queries |
| Very common word | `the`, `and` | Stop word filtering (0 results) |
| Domain-specific | `laravel`, `web development` | Relevance and speed on real topics |

---

## Why BM25 Is Often Faster

1. **Pre-computed average document length**  
   Cached and reused; avoids repeated DB work.

2. **Saturation and scoring**  
   Saturation limits effect of very high term frequency, reducing extra work.

3. **IDF and normalization**  
   Simpler, cheaper scoring and normalization than some TF-IDF variants.

4. **Implementation**  
   More direct use of indexes and fewer repeated lookups.

---

## Interview Talking Points

> *"I implemented both TF-IDF and BM25 search algorithms from scratch and benchmarked them on ~75 documents with nearly 4,000 unique terms. BM25 was consistently 1.5–2.5x faster than TF-IDF across single-word and multi-term queries."*

> *"The largest gain was on multi-word queries with high document frequency: BM25 reduced time from ~144 ms to ~58 ms – about 2.5x faster – thanks to saturation and more efficient scoring."*

> *"I added stop word filtering; the query 'the' returns 0 results in about 0.05 ms, which shows that early filtering can significantly reduce unnecessary work."*

> *"This showed that performance isn’t only about Big-O complexity; caching, indexing, and query design matter a lot in practice."*

> *"I integrated Meilisearch as a third option and discovered my custom BM25 was competitive at this scale (75 docs) – benchmark before assuming production tools always win. Choose tools based on actual requirements, not hype."*

---

## Index Statistics (Example)

| Metric | Value |
|--------|-------|
| Total documents | 75 |
| Unique terms | 3,971 |
| Avg document length | ~190 words |
| Typical query time | <150 ms |

---

## Future Test Ideas

- [x] Side-by-side comparison view (same query, all three algorithms)
- [ ] Performance badge in search results (e.g. “⚡ BM25 – optimized”)
- [ ] Export benchmark data (JSON/CSV)
- [ ] Charts for algorithm usage and execution times
- [ ] More extreme cases: very long documents, very large term vocabularies
