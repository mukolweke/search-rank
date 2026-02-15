<template>
    <div class="space-y-6">
        <h1 class="text-2xl font-bold text-slate-700">Document Manager</h1>

        <div class="bg-white rounded-lg shadow-md p-6 space-y-4">
            <h2 class="text-lg font-semibold">Add Document</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <input
                    v-model="newTitle"
                    type="text"
                    placeholder="Document title"
                    class="px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                />
                <div class="sm:col-span-2">
                    <textarea
                        v-model="newContent"
                        rows="4"
                        placeholder="Document content..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                    />
                </div>
                <button
                    @click="addDocument"
                    :disabled="
                        !newTitle.trim() || !newContent.trim() || isAdding
                    "
                    class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 transition-colors"
                >
                    {{ isAdding ? "Adding..." : "Add Document" }}
                </button>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-lg font-semibold mb-4">Bulk Upload</h2>
            <div class="flex items-center gap-4">
                <input
                    ref="fileInput"
                    type="file"
                    accept=".txt,.csv,.json"
                    class="text-sm"
                    @change="handleBulkUpload"
                />
                <span class="text-sm text-slate-500"
                    >Accept .txt, .csv, .json</span
                >
            </div>
        </div>

        <div
            v-if="error"
            class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800"
        >
            {{ error }}
        </div>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <h2 class="text-lg font-semibold p-4 border-b">
                Documents ({{ documents.length }})
            </h2>
            <ul class="divide-y divide-slate-200">
                <li
                    v-for="doc in documents"
                    :key="doc.id"
                    class="p-4 flex justify-between items-start hover:bg-slate-50"
                >
                    <div class="flex-1 min-w-0">
                        <h3 class="font-medium text-slate-800 truncate">
                            {{ doc.title }}
                        </h3>
                        <p class="text-sm text-slate-500 mt-1">
                            {{ doc.word_count }} terms
                        </p>
                    </div>
                    <button
                        @click="deleteDoc(doc.id)"
                        class="ml-4 text-red-600 hover:text-red-800 text-sm font-medium"
                    >
                        Delete
                    </button>
                </li>
            </ul>
            <div
                v-if="documents.length === 0"
                class="p-8 text-center text-slate-500"
            >
                No documents yet. Add one above or use bulk upload.
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { useSearchStore } from "../stores/search";

const store = useSearchStore();
const newTitle = ref("");
const newContent = ref("");
const isAdding = ref(false);
const fileInput = ref(null);

const documents = computed(() => store.documents);
const error = computed(() => store.error);

onMounted(() => store.fetchDocuments());

const addDocument = async () => {
    if (!newTitle.value.trim() || !newContent.value.trim()) return;
    isAdding.value = true;
    try {
        await store.uploadDocument({
            title: newTitle.value.trim(),
            content: newContent.value.trim(),
        });
        newTitle.value = "";
        newContent.value = "";
    } finally {
        isAdding.value = false;
    }
};

const deleteDoc = async (id) => {
    if (!confirm("Delete this document?")) return;
    await store.deleteDocument(id);
};

const handleBulkUpload = async (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    try {
        await store.bulkUpload(file);
        if (fileInput.value) fileInput.value.value = "";
    } catch (_) {}
};
</script>
