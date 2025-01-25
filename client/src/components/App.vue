<template>
    <div id="wrapper">

        <!-- Header -->
        <div class="p-4 bg-white shadow-lg text-center relative z-10">
            <RouterLink to="/">Vite + Vue</RouterLink>
        </div>

        <!-- Content -->
        <main class="flex flex-grow">
            <div id="content" class="flex flex-col flex-grow">
                <div class="flex-grow-1 d-flex flex-column" push-target>
                    <div id="content-inner" class="flex-grow flex flex-col">
                        <router-view />
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';

</script>