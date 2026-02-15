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

onMounted(() => store.fetchStats());
</script>
