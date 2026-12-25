<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <div v-show="message">
        <p class="greska">
            {{ message }}
        </p>
    </div>
</template>
