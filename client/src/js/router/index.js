import { createWebHistory, createRouter } from "vue-router";
import routes from "./routes";

const router = createRouter({
    history: createWebHistory(),
    routes,
    linkActiveClass: "active",
    linkExactActiveClass: "exact-active",
});

//guard clause
router.beforeEach(async (...args) => {
    let [to, from, next] = args;
    next();
})

router.afterEach(async (to, from, next) => {
    document.title = (to.meta.title ? to.meta.title + ' · ' : '') + 'Score Tracker';
});

export default router;