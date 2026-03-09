<template>
    <div class="comparison-container mt-6">
        <h2 class="text-xl font-bold text-slate-700 mb-2">Algorithm Comparison</h2>
        <p class="text-slate-500 text-sm mb-6">Query: "{{ query }}"</p>

        <!-- Performance Summary -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="algo-card bg-white rounded-lg shadow-md p-4 border-2 border-slate-200">
                <h3 class="font-semibold text-slate-700 mb-3">TF-IDF (Custom)</h3>
                <div class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Time:</span>
                        <span class="font-medium">{{ results.tfidf.execution_time_ms }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Results:</span>
                        <span class="font-medium">{{ results.tfidf.total }}</span>
                    </div>
                </div>
                <div class="mt-3 px-3 py-1 rounded text-center text-xs font-semibold" :class="perfClass('tfidf')">
                    {{ perfLabel('tfidf') }}
                </div>
            </div>

            <div class="algo-card bg-white rounded-lg shadow-md p-4 border-2 border-slate-200">
                <h3 class="font-semibold text-slate-700 mb-3">BM25 (Custom)</h3>
                <div class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Time:</span>
                        <span class="font-medium">{{ results.bm25.execution_time_ms }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Results:</span>
                        <span class="font-medium">{{ results.bm25.total }}</span>
                    </div>
                </div>
                <div class="mt-3 px-3 py-1 rounded text-center text-xs font-semibold" :class="perfClass('bm25')">
                    {{ perfLabel('bm25') }}
                </div>
            </div>

            <div class="algo-card bg-white rounded-lg shadow-md p-4 border-2 border-indigo-300 bg-indigo-50/50">
                <h3 class="font-semibold text-slate-700 mb-3">Meilisearch (Production)</h3>
                <div class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Time:</span>
                        <span class="font-medium">{{ results.meilisearch.execution_time_ms }}ms</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Results:</span>
                        <span class="font-medium">{{ results.meilisearch.total }}</span>
                    </div>
                </div>
                <div class="mt-3 px-3 py-1 rounded text-center text-xs font-semibold" :class="perfClass('meilisearch')">
                    {{ perfLabel('meilisearch') }}
                </div>
            </div>
        </div>

        <!-- Bar Chart -->
        <div class="mb-6">
            <h3 class="text-lg font-semibold text-slate-700 mb-3">Execution Time Comparison</h3>
            <div class="space-y-3">
                <div class="flex items-center gap-4">
                    <span class="w-24 text-sm font-medium">TF-IDF</span>
                    <div class="flex-1 bg-slate-100 rounded-lg overflow-hidden h-9">
                        <div
                            class="bar h-full flex items-center justify-end pr-2 text-white text-sm font-medium bg-violet-500 transition-all duration-500"
                            :style="{ width: barWidth('tfidf') }"
                        >
                            {{ barWidth('tfidf') !== '0%' ? results.tfidf.execution_time_ms + 'ms' : '' }}
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="w-24 text-sm font-medium">BM25</span>
                    <div class="flex-1 bg-slate-100 rounded-lg overflow-hidden h-9">
                        <div
                            class="bar h-full flex items-center justify-end pr-2 text-white text-sm font-medium bg-blue-500 transition-all duration-500"
                            :style="{ width: barWidth('bm25') }"
                        >
                            {{ barWidth('bm25') !== '0%' ? results.bm25.execution_time_ms + 'ms' : '' }}
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="w-24 text-sm font-medium">Meilisearch</span>
                    <div class="flex-1 bg-slate-100 rounded-lg overflow-hidden h-9">
                        <div
                            class="bar h-full flex items-center justify-end pr-2 text-white text-sm font-medium bg-emerald-500 transition-all duration-500"
                            :style="{ width: barWidth('meilisearch') }"
                        >
                            {{ barWidth('meilisearch') !== '0%' ? results.meilisearch.execution_time_ms + 'ms' : '' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Winner -->
        <div class="mb-6 p-4 rounded-lg bg-gradient-to-r from-indigo-500 to-violet-600 text-white text-center">
            <h3 class="font-bold text-lg">Fastest: {{ fastestName }}</h3>
            <p class="text-sm opacity-90 mt-1">{{ winnerMessage }}</p>
        </div>

        <!-- Side-by-side Results -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="results-column bg-white rounded-lg shadow-md p-4 border border-slate-200">
                <h4 class="font-semibold text-slate-700 mb-3 pb-2 border-b border-slate-200">TF-IDF Results</h4>
                <div
                    v-for="r in results.tfidf.data.slice(0, 5)"
                    :key="'tfidf-' + r.id"
                    class="flex justify-between items-center py-2 px-2 rounded bg-slate-50 mb-1 text-sm"
                >
                    <span class="truncate flex-1 mr-2">{{ r.title }}</span>
                    <span class="text-indigo-600 font-medium shrink-0">{{ (r.score ?? 0).toFixed(4) }}</span>
                </div>
            </div>
            <div class="results-column bg-white rounded-lg shadow-md p-4 border border-slate-200">
                <h4 class="font-semibold text-slate-700 mb-3 pb-2 border-b border-slate-200">BM25 Results</h4>
                <div
                    v-for="r in results.bm25.data.slice(0, 5)"
                    :key="'bm25-' + r.id"
                    class="flex justify-between items-center py-2 px-2 rounded bg-slate-50 mb-1 text-sm"
                >
                    <span class="truncate flex-1 mr-2">{{ r.title }}</span>
                    <span class="text-indigo-600 font-medium shrink-0">{{ (r.score ?? 0).toFixed(4) }}</span>
                </div>
            </div>
            <div class="results-column bg-white rounded-lg shadow-md p-4 border-2 border-indigo-300 bg-indigo-50/30">
                <h4 class="font-semibold text-slate-700 mb-3 pb-2 border-b border-indigo-200">Meilisearch Results</h4>
                <div
                    v-for="r in results.meilisearch.data.slice(0, 5)"
                    :key="'meili-' + r.id"
                    class="flex justify-between items-center py-2 px-2 rounded bg-white/80 mb-1 text-sm"
                >
                    <span class="truncate flex-1 mr-2">{{ r.title }}</span>
                    <span class="text-indigo-600 font-medium shrink-0">{{ (r.score ?? 0).toFixed(4) }}</span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    results: { type: Object, required: true },
    query: { type: String, default: '' },
});

const maxTime = computed(() => {
    return Math.max(
        props.results.tfidf.execution_time_ms || 0,
        props.results.bm25.execution_time_ms || 0,
        props.results.meilisearch.execution_time_ms || 0,
        1
    );
});

const barWidth = (algo) => {
    const t = props.results[algo]?.execution_time_ms || 0;
    const pct = (t / maxTime.value) * 100;
    return `${Math.max(pct, 2)}%`;
};

const times = computed(() => ({
    tfidf: props.results.tfidf.execution_time_ms || 0,
    bm25: props.results.bm25.execution_time_ms || 0,
    meilisearch: props.results.meilisearch.execution_time_ms || 0,
}));

const minTime = computed(() => Math.min(...Object.values(times.value).filter(Boolean)) || 1);

const perfClass = (algo) => {
    const t = times.value[algo];
    if (t === minTime.value && t > 0) return 'bg-emerald-500 text-white';
    if (t <= minTime.value * 1.5) return 'bg-blue-500 text-white';
    return 'bg-red-500 text-white';
};

const perfLabel = (algo) => {
    const t = times.value[algo];
    if (t === minTime.value && t > 0) return '⚡ Fastest';
    if (t <= minTime.value * 1.5) return '✓ Fast';
    return 'Slower';
};

const fastestName = computed(() => {
    const arr = [
        { name: 'TF-IDF', t: times.value.tfidf },
        { name: 'BM25', t: times.value.bm25 },
        { name: 'Meilisearch', t: times.value.meilisearch },
    ];
    const min = Math.min(...arr.map((x) => x.t).filter(Boolean));
    return arr.find((x) => x.t === min)?.name || 'Meilisearch';
});

const winnerMessage = computed(() => {
    const f = fastestName.value;
    const key = f.toLowerCase().replace('-', '');
    const fastestT = times.value[key] ?? minTime.value;
    const parts = [];
    if (f !== 'TF-IDF' && times.value.tfidf > 0) {
        parts.push(`${(times.value.tfidf / fastestT).toFixed(1)}× faster than TF-IDF`);
    }
    if (f !== 'BM25' && times.value.bm25 > 0) {
        parts.push(`${(times.value.bm25 / fastestT).toFixed(1)}× faster than BM25`);
    }
    if (f !== 'Meilisearch' && times.value.meilisearch > 0) {
        parts.push(`${(times.value.meilisearch / fastestT).toFixed(1)}× faster than Meilisearch`);
    }
    return parts.join(', ') || 'Production search engines typically outperform custom implementations.';
});
</script>
