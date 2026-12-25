<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { update } from '@/routes/lozinka';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Postavite svoju lozinku',
        description: 'Prijavili ste se privremenom lozinkom. Izaberite novu da biste nastavili.',
    },
});
</script>

<template>
    <Head title="Nova lozinka" />

    <Form v-bind="update.form()" :reset-on-error="['password', 'password_confirmation']"
        v-slot="{ errors, processing }" class="flex flex-col gap-6 auth-form login-form">
        <div class="grid gap-6 login-fields">
            <div class="grid gap-2 login-field">
                <Label for="password" class="login-label">Nova lozinka</Label>
                <PasswordInput id="password" required autofocus autocomplete="new-password" name="password"
                    placeholder="Nova lozinka" :passwordrules="passwordRules" class="login-input"/>
                <InputError :message="errors.password" class="login-error"/>
            </div>

            <div class="grid gap-2 login-field">
                <Label for="password_confirmation" class="login-label">Potvrdite lozinku</Label>
                <PasswordInput id="password_confirmation" required autocomplete="new-password"
                    name="password_confirmation" placeholder="Potvrdite lozinku" :passwordrules="passwordRules" class="login-input"/>
            </div>

            <Button type="submit" class="mt-2 w-full login-button" :disabled="processing">
                <Spinner v-if="processing" />
                Sačuvaj lozinku
            </Button>
        </div>

        <div class="text-muted-foreground text-center text-sm login-register">
            <Link :href="logout()" as="button">Odjavi se</Link>
        </div>
    </Form>
</template>
