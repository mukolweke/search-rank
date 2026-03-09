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
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <input
                    ref="fileInput"
                    type="file"
                    accept=".txt,.csv,.json"
                    class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                    :disabled="isBulkUploading"
                    @change="selectedFile = $event.target.files?.[0] ?? null"
                />
                <button
                    @click="handleBulkUpload"
                    :disabled="!selectedFile || isBulkUploading"
                    class="shrink-0 px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors flex items-center justify-center gap-2"
                >
                    <svg
                        v-if="isBulkUploading"
                        class="animate-spin h-5 w-5"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        />
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        />
                    </svg>
                    {{ isBulkUploading ? "Uploading..." : "Upload" }}
                </button>
                <span class="text-sm text-slate-500">Accept .txt, .csv, .json</span>
            </div>
            <p v-if="selectedFile && !isBulkUploading" class="mt-2 text-sm text-slate-600">
                Selected: {{ selectedFile.name }}
            </p>
            <div
                v-if="bulkUploadFeedback"
                class="mt-4 p-3 rounded-lg text-sm"
                :class="bulkUploadFeedback.errors?.length
                    ? 'bg-amber-50 border border-amber-200 text-amber-800'
                    : 'bg-green-50 border border-green-200 text-green-800'"
            >
                <p class="font-medium">{{ bulkUploadFeedback.message }}</p>
                <ul v-if="bulkUploadFeedback.errors?.length" class="mt-2 list-disc list-inside space-y-1">
                    <li v-for="(err, i) in bulkUploadFeedback.errors" :key="i">{{ err }}</li>
                </ul>
            </div>
        </div>

        <div
            v-if="error"
            class="p-4 bg-amber-50 border border-amber-200 rounded-lg text-amber-800"
        >
            {{ error }}
        </div>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-4 border-b flex flex-col sm:flex-row sm:items-center gap-4">
                <h2 class="text-lg font-semibold shrink-0">
                    Documents ({{ documents.length }})
                </h2>
                <div class="flex-1 min-w-0">
                    <input
                        v-model="titleSearch"
                        type="text"
                        placeholder="Search documents by title..."
                        class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                        @input="debouncedSearch"
                        @keyup.enter="searchDocuments"
                    />
                </div>
                <button
                    v-if="titleSearch.trim()"
                    @click="clearSearch"
                    class="px-3 py-2 text-sm font-medium text-slate-600 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition-colors"
                >
                    Clear
                </button>
            </div>
            <ul class="divide-y divide-slate-200">
                <li
                    v-for="doc in documents"
                    :key="doc.id"
                    class="p-4 flex justify-between items-start hover:bg-slate-50"
                >
                    <button
                        class="flex-1 min-w-0 text-left group"
                        @click="viewDocument(doc)"
                    >
                        <h3 class="font-medium text-slate-800 truncate group-hover:text-indigo-600 group-hover:underline">
                            {{ doc.title }}
                        </h3>
                        <p class="text-sm text-slate-500 mt-1">
                            {{ doc.word_count }} terms
                        </p>
                    </button>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            @click.stop="viewDocument(doc)"
                            class="px-3 py-1 text-sm font-medium text-indigo-600 hover:bg-indigo-50 rounded transition-colors"
                        >
                            View
                        </button>
                        <button
                            @click.stop="deleteDoc(doc.id)"
                            class="text-red-600 hover:text-red-800 text-sm font-medium"
                        >
                            Delete
                        </button>
                    </div>
                </li>
            </ul>
            <div
                v-if="documents.length === 0"
                class="p-8 text-center text-slate-500"
            >
                {{ titleSearch.trim() ? 'No documents match your search.' : 'No documents yet. Add one above or use bulk upload.' }}
            </div>
        </div>

        <DocumentViewerModal
            v-model="showDocumentViewer"
            :document="selectedDocument"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import DocumentViewerModal from "../components/DocumentViewerModal.vue";
import { useSearchStore } from "../stores/search";

const store = useSearchStore();
const newTitle = ref("");
const newContent = ref("");
const isAdding = ref(false);
const isBulkUploading = ref(false);
const selectedFile = ref(null);
const fileInput = ref(null);
const titleSearch = ref("");
let searchTimeout = null;

const documents = computed(() => store.documents);
const error = computed(() => store.error);

const debouncedSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(searchDocuments, 300);
};

const searchDocuments = () => {
    store.fetchDocuments(titleSearch.value);
};

const clearSearch = () => {
    titleSearch.value = "";
    store.fetchDocuments();
};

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
        searchDocuments();
    } finally {
        isAdding.value = false;
    }
};

const viewDocument = (doc) => {
    selectedDocument.value = doc;
    showDocumentViewer.value = true;
};

const deleteDoc = async (id) => {
    if (!confirm("Delete this document?")) return;
    await store.deleteDocument(id);
};

const bulkUploadFeedback = ref(null);
const showDocumentViewer = ref(false);
const selectedDocument = ref(null);

const handleBulkUpload = async () => {
    const file = selectedFile.value;
    if (!file) return;
    isBulkUploading.value = true;
    bulkUploadFeedback.value = null;
    try {
        const result = await store.bulkUpload(file);
        selectedFile.value = null;
        if (fileInput.value) fileInput.value.value = "";
        bulkUploadFeedback.value = result;
        searchDocuments();
    } catch (_) {
        // Error handled by store
    } finally {
        isBulkUploading.value = false;
    }
};
</script>
