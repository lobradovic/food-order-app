<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="auth-page">
        <div class="auth-slika">
            <Link :href="home()">
                <img src="/images/logo-white.png" alt="Restoran Pavle" width="1024" height="148" />
            </Link>
        </div>
        <main class="auth-container">
            <h1 class="auth-title">{{ title }}</h1>
            <p class="auth-description">{{ description }}</p>
            <slot />
        </main>
    </div>
</template>
