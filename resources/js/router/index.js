import { createRouter, createWebHistory } from 'vue-router';

const routes = [
    {
        path: '/',
        name: 'search',
        component: () => import('../pages/SearchInterface.vue'),
        meta: { title: 'Search' },
    },
    {
        path: '/documents',
        name: 'documents',
        component: () => import('../pages/DocumentManager.vue'),
        meta: { title: 'Documents' },
    },
    {
        path: '/stats',
        name: 'stats',
        component: () => import('../pages/Statistics.vue'),
        meta: { title: 'Statistics' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach((to, _from, next) => {
    document.title = to.meta.title ? `${to.meta.title} - SearchRank` : 'SearchRank';
    next();
});

export default router;
