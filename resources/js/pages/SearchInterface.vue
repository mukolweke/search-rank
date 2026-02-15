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

            <div class="mt-4 flex gap-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="algorithm"
                        type="radio"
                        value="tfidf"
                        class="text-indigo-600 focus:ring-indigo-500"
                    />
                    <span class="text-sm font-medium">TF-IDF</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input
                        v-model="algorithm"
                        type="radio"
                        value="bm25"
                        class="text-indigo-600 focus:ring-indigo-500"
                    />
                    <span class="text-sm font-medium text-slate-500"
                        >BM25 (coming soon)</span
                    >
                </label>
            </div>
        </div>

        <div
            v-if="error"
            class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800"
        >
            {{ error }}
        </div>

        <div v-if="executionTimeMs > 0" class="text-sm text-slate-500">
            Search completed in {{ executionTimeMs.toFixed(2) }}ms
            <span v-if="cached" class="ml-2 text-amber-600">(cached)</span>
        </div>

        <div class="space-y-4">
            <div
                v-for="result in searchResults"
                :key="result.id"
                class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow"
            >
                <h3 class="text-lg font-semibold text-indigo-600 mb-2">
                    {{ result.title }}
                </h3>
                <div class="text-sm text-green-600 font-medium mb-2">
                    Score: {{ result.score.toFixed(4) }}
                </div>
                <p
                    class="text-slate-600 text-sm leading-relaxed"
                    v-html="result.snippet"
                />
            </div>

            <div
                v-if="!isSearching && searchResults.length === 0 && hasSearched"
                class="text-center py-12 text-slate-500"
            >
                No results found. Try a different query or add more documents.
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useSearchStore } from "../stores/search";

const store = useSearchStore();
const query = ref(store.searchQuery || "");
const algorithm = ref(store.selectedAlgorithm);

const searchResults = computed(() => store.searchResults);
const isSearching = computed(() => store.isSearching);
const error = computed(() => store.error);
const executionTimeMs = computed(() => store.executionTimeMs);
const cached = computed(() => store.cached);
const hasSearched = computed(() => store.searchQuery !== "");

const handleSearch = async () => {
    if (!query.value.trim()) return;
    store.selectedAlgorithm = algorithm.value;
    await store.executeSearch(query.value.trim());
};
</script>
