export default [
    {
        name: 'login',
        path: '/login',
        component: () => import('@/components/auth/Login.vue'),
        // beforeEnter: guestMiddleware,
        meta: {
            title: 'Login'
        }
    },
    {
        name: 'register',
        path: '/register',
        component: () => import('@/components/auth/Register.vue'),
        // beforeEnter: guestMiddleware,
        meta: {
            title: 'Register'
        }
    },
    {
        name: 'logout',
        path: '/logout',
        component: () => import('@/components/auth/Logout.vue'),
        // beforeEnter: userMiddleware,
        meta: {
            title: 'Logout'
        }
    },
    {
        name: "app",
        path: "/",
        // beforeEnter: userMiddleware,
        children: [
            {
                name: 'start',
                path: '',
                component: () => import('@/components/pages/Index.vue'),
                meta: {
                    title: 'Index'
                }
            },
        ]
    },
    {
        path: "/:pathMatch(.*)*",
        name: "default",
        redirect: "/"
    }
];