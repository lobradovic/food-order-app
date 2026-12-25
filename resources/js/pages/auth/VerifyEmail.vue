<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Potvrda e-mail adrese',
        description:
            'Kliknite na link koji smo vam upravo poslali e-poštom.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Potvrda e-mail adrese" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600 login-status"
    >
        Poslali smo novi link na e-mail adresu iz registracije.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center login-register"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />
            Pošalji link ponovo
        </Button>

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">
            Odjavi se
        </TextLink>
    </Form>
</template>
