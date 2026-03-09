import { defineStore } from 'pinia';
import axios from 'axios';

export const useSearchStore = defineStore('search', {
    state: () => ({
        documents: [],
        searchResults: [],
        searchQuery: '',
        selectedAlgorithm: 'tfidf',
        isSearching: false,
        stats: null,
        executionTimeMs: 0,
        cached: false,
        error: null,
        comparisonResults: null,
    }),

    actions: {
        async uploadDocument(payload) {
            this.error = null;
            try {
                const { data } = await axios.post('/api/documents', payload);
                await this.fetchDocuments();
                return data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Failed to upload document';
                throw err;
            }
        },

        async fetchDocuments(searchTitle = '') {
            this.error = null;
            try {
                const params = searchTitle ? { search: searchTitle.trim() } : {};
                const { data } = await axios.get('/api/documents', { params });
                this.documents = data.data || [];
                return this.documents;
            } catch (err) {
                this.error = err.response?.data?.message || 'Failed to fetch documents';
                throw err;
            }
        },

        async deleteDocument(id) {
            this.error = null;
            try {
                await axios.delete(`/api/documents/${id}`);
                this.documents = this.documents.filter(d => d.id !== id);
            } catch (err) {
                this.error = err.response?.data?.message || 'Failed to delete document';
                throw err;
            }
        },

        async executeSearch(query, algorithm = null) {
            this.searchQuery = query;
            this.selectedAlgorithm = algorithm || this.selectedAlgorithm;
            this.isSearching = true;
            this.error = null;
            try {
                const { data } = await axios.post('/api/search', {
                    query,
                    algorithm: this.selectedAlgorithm,
                    limit: 10,
                });
                this.searchResults = data.data || [];
                this.executionTimeMs = data.execution_time_ms || 0;
                this.cached = data.cached ?? false;
                return this.searchResults;
            } catch (err) {
                this.error = err.response?.data?.message || 'Search failed';
                this.searchResults = [];
                throw err;
            } finally {
                this.isSearching = false;
            }
        },

        async executeCompare(query, limit = 10) {
            this.searchQuery = query;
            this.isSearching = true;
            this.error = null;
            try {
                const { data } = await axios.post('/api/search/compare', {
                    query,
                    limit,
                });
                this.comparisonResults = data;
                return this.comparisonResults;
            } catch (err) {
                this.error = err.response?.data?.message || 'Comparison failed';
                this.comparisonResults = null;
                throw err;
            } finally {
                this.isSearching = false;
            }
        },

        async clearSearchCache() {
            this.error = null;
            try {
                await axios.post('/api/search/clear-cache');
                return true;
            } catch (err) {
                this.error = err.response?.data?.message || 'Failed to clear cache';
                throw err;
            }
        },

        async fetchStats() {
            this.error = null;
            try {
                const { data } = await axios.get('/api/stats');
                this.stats = data;
                return this.stats;
            } catch (err) {
                this.error = err.response?.data?.message || 'Failed to fetch stats';
                throw err;
            }
        },

        async bulkUpload(file) {
            this.error = null;
            const formData = new FormData();
            formData.append('file', file);
            try {
                const { data } = await axios.post('/api/documents/bulk-upload', formData, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                });
                await this.fetchDocuments();
                return data;
            } catch (err) {
                this.error = err.response?.data?.message || 'Bulk upload failed';
                throw err;
            }
        },
    },
});
