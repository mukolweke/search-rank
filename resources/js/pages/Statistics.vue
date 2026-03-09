<template>
    <div class="space-y-6">
        <h1 class="text-2xl font-bold text-slate-700">Statistics</h1>

        <div
            v-if="error"
            class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800"
        >
            {{ error }}
        </div>

        <div v-if="stats" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-sm font-medium text-slate-500">
                    Total Documents
                </h3>
                <p class="text-2xl font-bold text-indigo-600 mt-1">
                    {{ stats.total_documents }}
                </p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-sm font-medium text-slate-500">Unique Terms</h3>
                <p class="text-2xl font-bold text-indigo-600 mt-1">
                    {{ stats.total_terms }}
                </p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-sm font-medium text-slate-500">
                    Avg Document Length
                </h3>
                <p class="text-2xl font-bold text-indigo-600 mt-1">
                    {{ stats.avg_doc_length?.toFixed(1) || 0 }}
                </p>
            </div>
        </div>

        <!-- Performance by Algorithm -->
        <div v-if="stats?.performance_by_algorithm && Object.keys(stats.performance_by_algorithm).length" class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold text-slate-700 mb-4">Performance by Algorithm</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 rounded-lg border-2 border-slate-200">
                    <h3 class="text-sm font-medium text-slate-500 uppercase">TF-IDF (Custom)</h3>
                    <p class="text-2xl font-bold text-violet-600 mt-1">
                        {{ formatAvgTime(stats.performance_by_algorithm.tfidf) }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">{{ stats.performance_by_algorithm.tfidf?.search_count || 0 }} searches</p>
                </div>
                <div class="p-4 rounded-lg border-2 border-slate-200">
                    <h3 class="text-sm font-medium text-slate-500 uppercase">BM25 (Custom)</h3>
                    <p class="text-2xl font-bold text-blue-600 mt-1">
                        {{ formatAvgTime(stats.performance_by_algorithm.bm25) }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">{{ stats.performance_by_algorithm.bm25?.search_count || 0 }} searches</p>
                </div>
                <div class="p-4 rounded-lg border-2 border-indigo-300 bg-indigo-50/50">
                    <h3 class="text-sm font-medium text-slate-500 uppercase">Meilisearch (Production)</h3>
                    <p class="text-2xl font-bold text-emerald-600 mt-1">
                        {{ formatAvgTime(stats.performance_by_algorithm.meilisearch) }}
                    </p>
                    <p class="text-xs text-slate-400 mt-1">{{ stats.performance_by_algorithm.meilisearch?.search_count || 0 }} searches</p>
                    <p v-if="stats.meilisearch_stats" class="text-xs text-slate-500 mt-2">
                        Index: {{ stats.meilisearch_stats?.numberOfDocuments ?? '—' }} docs
                    </p>
                </div>
            </div>
        </div>

        <div
            v-if="stats?.recent_searches?.length"
            class="bg-white rounded-lg shadow-md overflow-hidden"
        >
            <h2 class="text-lg font-semibold p-4 border-b">Recent Searches</h2>
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th
                            class="px-4 py-2 text-left text-xs font-medium text-slate-500 uppercase"
                        >
                            Query
                        </th>
                        <th
                            class="px-4 py-2 text-left text-xs font-medium text-slate-500 uppercase"
                        >
                            Algorithm
                        </th>
                        <th
                            class="px-4 py-2 text-left text-xs font-medium text-slate-500 uppercase"
                        >
                            Results
                        </th>
                        <th
                            class="px-4 py-2 text-left text-xs font-medium text-slate-500 uppercase"
                        >
                            Time (ms)
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    <tr
                        v-for="log in stats.recent_searches"
                        :key="log.id"
                        class="hover:bg-slate-50"
                    >
                        <td class="px-4 py-3 text-sm">{{ log.query }}</td>
                        <td class="px-4 py-3 text-sm">{{ log.algorithm }}</td>
                        <td class="px-4 py-3 text-sm">
                            {{ log.results_count }}
                        </td>
                        <td class="px-4 py-3 text-sm">
                            {{ log.execution_time_ms }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-else-if="stats && !stats.recent_searches?.length"
            class="text-slate-500 py-8 text-center"
        >
            No search history yet.
        </div>
    </div>
</template>

<script setup>
import { computed, onMounted } from "vue";
import { useSearchStore } from "../stores/search";

const store = useSearchStore();
const stats = computed(() => store.stats);
const error = computed(() => store.error);

function formatAvgTime(algo) {
    if (!algo?.avg_time_ms) return '— ms';
    const n = Number(algo.avg_time_ms);
    return (Math.round(n * 100) / 100).toFixed(2) + ' ms';
}

onMounted(() => store.fetchStats());
</script>
