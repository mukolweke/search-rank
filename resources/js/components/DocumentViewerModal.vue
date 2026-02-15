<template>
    <Teleport to="body">
        <Transition name="modal">
            <div
                v-if="modelValue"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
                @click.self="$emit('update:modelValue', false)"
            >
                <div
                    class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="document-title"
                >
                    <div class="flex items-center justify-between p-4 border-b shrink-0">
                        <h2
                            id="document-title"
                            class="text-lg font-semibold text-slate-800 truncate pr-4"
                        >
                            {{ document?.title }}
                        </h2>
                        <button
                            type="button"
                            class="p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
                            aria-label="Close"
                            @click="$emit('update:modelValue', false)"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-4 overflow-y-auto flex-1 space-y-4">
                        <div v-if="document?.word_count" class="text-sm text-slate-500">
                            {{ document.word_count }} terms indexed
                        </div>
                        <div class="prose prose-slate max-w-none">
                            <div
                                class="text-slate-700 whitespace-pre-wrap leading-relaxed"
                                v-html="highlightedContent"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { computed, onMounted, onUnmounted } from "vue";

const props = defineProps({
    modelValue: Boolean,
    document: {
        type: Object,
        default: null,
    },
    /** Terms to highlight in content (e.g. from search query) */
    highlightTerms: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(["update:modelValue"]);

const handleEscape = (e) => {
    if (e.key === "Escape" && props.modelValue) emit("update:modelValue", false);
};

onMounted(() => {
    document.addEventListener("keydown", handleEscape);
});

onUnmounted(() => {
    document.removeEventListener("keydown", handleEscape);
});

const highlightedContent = computed(() => {
    let text = props.document?.content ?? "";
    if (!text) return "";

    // Escape HTML first
    text = text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");

    const terms = props.highlightTerms.filter((t) => t && t.length > 1);
    terms.forEach((term) => {
        const regex = new RegExp(`(${escapeRegex(term)})`, "gi");
        text = text.replace(regex, "<mark>$1</mark>");
    });

    return text;
});

function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
}
</script>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}
.modal-enter-active .bg-white,
.modal-leave-active .bg-white {
    transition: transform 0.2s ease;
}
.modal-enter-from .bg-white,
.modal-leave-to .bg-white {
    transform: scale(0.95);
}
</style>
