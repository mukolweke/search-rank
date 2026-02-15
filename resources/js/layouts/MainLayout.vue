<template>
    <div class="min-h-screen bg-slate-50">
        <nav class="bg-indigo-600 text-white shadow-lg">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between h-14">
                    <div class="flex items-center">
                        <router-link
                            to="/"
                            class="text-xl font-semibold tracking-tight"
                        >
                            SearchRank
                        </router-link>
                        <div class="hidden sm:ml-8 sm:flex sm:space-x-4">
                            <router-link
                                to="/"
                                class="px-3 py-2 rounded-md text-sm font-medium transition-colors"
                                :class="
                                    isActive('/')
                                        ? 'bg-indigo-700'
                                        : 'hover:bg-indigo-500'
                                "
                            >
                                Search
                            </router-link>
                            <router-link
                                to="/documents"
                                class="px-3 py-2 rounded-md text-sm font-medium transition-colors"
                                :class="
                                    isActive('/documents')
                                        ? 'bg-indigo-700'
                                        : 'hover:bg-indigo-500'
                                "
                            >
                                Documents
                            </router-link>
                            <router-link
                                to="/stats"
                                class="px-3 py-2 rounded-md text-sm font-medium transition-colors"
                                :class="
                                    isActive('/stats')
                                        ? 'bg-indigo-700'
                                        : 'hover:bg-indigo-500'
                                "
                            >
                                Statistics
                            </router-link>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <slot />
        </main>
    </div>
</template>

<script setup>
import { useRoute } from "vue-router";

const route = useRoute();

const isActive = (path) => {
    if (path === "/") return route.path === "/";
    return route.path.startsWith(path);
};
</script>
