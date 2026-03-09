<template>
    <div class="space-y-6">
        <h1 class="text-2xl font-bold text-slate-700">Search</h1>

        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex gap-4 flex-wrap">
                <div class="flex-1 min-w-[200px]">
                    <input
                        v-model="query"
                        type="text"
                        placeholder="Enter your search query..."
                        class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                        @keyup.enter="handleSearch"
                    />
                </div>
                <button
                    @click="handleSearch"
                    :disabled="isSearching || !query.trim()"
                    class="px-6 py-3 bg-indigo-600 text-white font-medium rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                >
                    {{ isSearching ? "Searching..." : "Search" }}
                </button>
            </div>

            <div class="mt-4 flex flex-wrap gap-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="algorithm"
                        type="radio"
                        value="tfidf"
                        class="text-indigo-600 focus:ring-indigo-500"
                        :disabled="compareMode"
                    />
                    <span class="text-sm font-medium">TF-IDF (Custom)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="algorithm"
                        type="radio"
                        value="bm25"
                        class="text-indigo-600 focus:ring-indigo-500"
                        :disabled="compareMode"
                    />
                    <span class="text-sm font-medium">BM25 (Custom)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="algorithm"
                        type="radio"
                        value="meilisearch"
                        class="text-indigo-600 focus:ring-indigo-500"
                        :disabled="compareMode"
                    />
                    <span class="text-sm font-medium">Meilisearch</span>
                    <span class="text-xs px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">Fast</span>
                </label>
            </div>
            <div class="mt-3">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="compareMode"
                        type="checkbox"
                        class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                    />
                    <span class="text-sm font-medium">Compare all algorithms side-by-side</span>
                </label>
            </div>
        </div>

        <div
            v-if="error"
            class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800"
        >
            {{ error }}
        </div>

        <div v-if="!compareMode && executionTimeMs > 0" class="flex items-center gap-3 flex-wrap">
            <span class="text-sm text-slate-500">
                Search completed in {{ executionTimeMs.toFixed(2) }}ms
                <span v-if="cached" class="ml-1 text-amber-600">(cached)</span>
            </span>
            <button
                @click="clearCache"
                :disabled="isClearingCache"
                class="text-sm px-3 py-1.5 text-slate-600 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition-colors disabled:opacity-50"
                title="Clear search cache to get fresh results"
            >
                {{ isClearingCache ? "Clearing..." : "Clear cache" }}
            </button>
        </div>

        <ComparisonView
            v-if="compareMode && store.comparisonResults"
            :results="store.comparisonResults"
            :query="query"
        />

        <div v-if="!compareMode" class="space-y-4">
            <div
                v-for="result in searchResults"
                :key="result.id"
                class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow cursor-pointer group"
                role="button"
                tabindex="0"
                @click="openDocument(result)"
                @keyup.enter="openDocument(result)"
            >
                <div class="flex items-start justify-between gap-2">
                    <h3 class="text-lg font-semibold text-indigo-600 mb-2 group-hover:text-indigo-700 group-hover:underline">
                        {{ result.title }}
                    </h3>
                    <span class="text-xs text-slate-400 shrink-0">View full document →</span>
                </div>
                <div class="text-sm text-green-600 font-medium mb-2">
                    Score: {{ result.score.toFixed(4) }}
                </div>
                <p
                    class="text-slate-600 text-sm leading-relaxed"
                    v-html="result.snippet"
                />
            </div>

            <div
                v-if="!compareMode && !isSearching && searchResults.length === 0 && hasSearched"
                class="text-center py-12 text-slate-500"
            >
                No results found. Try a different query or add more documents.
            </div>
        </div>

        <DocumentViewerModal
            v-model="showDocumentViewer"
            :document="selectedDocument"
            :highlight-terms="query ? query.trim().toLowerCase().split(/\s+/).filter(t => t.length > 1) : []"
        />
    </div>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import DocumentViewerModal from "../components/DocumentViewerModal.vue";
import ComparisonView from "../components/ComparisonView.vue";
import { useSearchStore } from "../stores/search";

const store = useSearchStore();
const showDocumentViewer = ref(false);
const selectedDocument = ref(null);
const query = ref(store.searchQuery || "");
const algorithm = ref(store.selectedAlgorithm);
const compareMode = ref(false);
const isClearingCache = ref(false);

const searchResults = computed(() => store.searchResults);
const isSearching = computed(() => store.isSearching);
const error = computed(() => store.error);
const executionTimeMs = computed(() => store.executionTimeMs);
const cached = computed(() => store.cached);
const hasSearched = computed(() => store.searchQuery !== "");

watch(compareMode, () => {
    if (compareMode.value) {
        store.comparisonResults = null;
    }
});

const handleSearch = async () => {
    if (!query.value.trim()) return;
    store.selectedAlgorithm = algorithm.value;
    store.comparisonResults = null;
    if (compareMode.value) {
        await store.executeCompare(query.value.trim());
    } else {
        await store.executeSearch(query.value.trim());
    }
};

const clearCache = async () => {
    isClearingCache.value = true;
    try {
        await store.clearSearchCache();
        if (query.value.trim()) {
            await handleSearch();
        }
    } finally {
        isClearingCache.value = false;
    }
};

const openDocument = (result) => {
    selectedDocument.value = {
        id: result.id,
        title: result.title,
        content: result.content,
        word_count: result.word_count,
    };
    showDocumentViewer.value = true;
};
</script>
