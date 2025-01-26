<template></template>

<script setup>
import { UserRoutes } from '@/js/api';
import { ref } from 'vue';
import { useRouter } from 'vue-router';

const router = useRouter();

try {
    UserRoutes.Logout()
    useRouter().replace('/login')
} catch (error) {
    console.error('Logout failed:', error);
}
</script>