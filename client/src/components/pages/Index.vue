<template>
    <section class="bg-white relative dark:bg-gray-900 bg-[url('https://flowbite.s3.amazonaws.com/docs/jumbotron/hero-pattern.svg')] dark:bg-[url('https://flowbite.s3.amazonaws.com/docs/jumbotron/hero-pattern-dark.svg')]">
        <div class="py-8 px-4 mx-auto max-w-(--breakpoint-xl) text-center lg:py-16 z-10 relative">
            <h1 class="mb-4 text-4xl font-extrabold tracking-tight leading-none text-gray-900 md:text-5xl lg:text-6xl dark:text-white">First page</h1>
            <p class="mb-8 text-lg font-normal text-gray-500 lg:text-xl sm:px-16 lg:px-48 dark:text-gray-200">Put whatever you like here....</p>
            <div v-if="!!user" class="flex flex-col gap-5">
                <div>{{ user }}</div>
                <div>
                    <RouterLink to="/logout" class="inline-flex justify-center items-center py-3 px-5 text-base font-medium text-center text-white rounded-lg bg-primary-700 hover:bg-primary-800 focus:ring-4 focus:ring-primary-300 dark:focus:ring-primary-900">
                        Logout
                    </RouterLink>
                </div>
            </div>
            <div v-else class="flex gap-3 justify-center">
                <RouterLink to="/login" class="inline-flex justify-center items-center py-3 px-5 text-base font-medium text-center text-white rounded-lg bg-primary-700 hover:bg-primary-800 focus:ring-4 focus:ring-primary-300 dark:focus:ring-primary-900">
                    Login
                </RouterLink>
                <RouterLink to="/register" class="inline-flex justify-center items-center py-3 px-5 text-base font-medium text-center text-white rounded-lg bg-primary-700 hover:bg-primary-800 focus:ring-4 focus:ring-primary-300 dark:focus:ring-primary-900">
                    Register
                </RouterLink>
            </div>
        </div>
        <div class="bg-linear-to-b from-blue-50 to-transparent dark:from-blue-900 w-full h-full absolute top-0 left-0 z-0"></div>
    </section>
</template>

<script setup>
import { UserRoutes } from '@/js/api';
import { onBeforeMount, ref } from 'vue';
import { RouterLink } from 'vue-router';

const user = ref(null)

onBeforeMount(getUser)

async function getUser() {
    try {
        const response = await UserRoutes.Show();
        user.value = response.data;
    } catch { }
}

</script>