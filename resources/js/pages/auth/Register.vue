<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

const tipNaloga = ref<'fizicko' | 'pravno'>('fizicko');

defineOptions({
    layout: {
        title: 'Kreirajte nalog',
        description: 'Unesite potrebne podatke u polja ispod za kreiranje naloga',
    },
});
</script>

<template>

    <Head title="Register" />

    <Form v-bind="store.form()" :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }" class="flex flex-col gap-6 auth-form login-form">
        <div class="grid gap-6 login-fields">
            <div class="grid gap-2 login-field">
                <span class="login-label">Vrsta naloga</span>
                <div class="tip-naloga">
                    <label><input type="radio" name="tip_naloga" value="fizicko" v-model="tipNaloga" /> Fizičko lice</label>
                    <label><input type="radio" name="tip_naloga" value="pravno" v-model="tipNaloga" /> Pravno lice</label>
                </div>
                <InputError :message="errors.tip_naloga" class="login-error"/>
            </div>

            <template v-if="tipNaloga === 'pravno'">
                <p class="auth-description">Podaci o firmi</p>

                <div class="grid gap-2 login-field">
                    <Label for="firma_naziv" class="login-label">Naziv firme</Label>
                    <Input id="firma_naziv" type="text" required name="firma_naziv" placeholder="Naziv firme" maxlength="255" autocomplete="organization" class="login-input"/>
                    <InputError :message="errors.firma_naziv" class="login-error"/>
                </div>

                <div class="grid gap-2 login-field">
                    <Label for="firma_pib" class="login-label">PIB</Label>
                    <Input id="firma_pib" type="text" required name="firma_pib" placeholder="9 cifara" inputmode="numeric" maxlength="20" class="login-input"/>
                    <InputError :message="errors.firma_pib" class="login-error"/>
                </div>

                <div class="grid gap-2 login-field">
                    <Label for="firma_maticni_broj" class="login-label">Matični broj</Label>
                    <Input id="firma_maticni_broj" type="text" required name="firma_maticni_broj" placeholder="8 cifara" inputmode="numeric" maxlength="20" class="login-input"/>
                    <InputError :message="errors.firma_maticni_broj" class="login-error"/>
                </div>

                <div class="grid gap-2 login-field">
                    <Label for="firma_email" class="login-label">E-mail firme</Label>
                    <Input id="firma_email" type="email" required name="firma_email" placeholder="firma@example.com" class="login-input"/>
                    <InputError :message="errors.firma_email" class="login-error"/>
                </div>

                <div class="grid gap-2 login-field">
                    <Label for="firma_adresa" class="login-label">Adresa firme</Label>
                    <Input id="firma_adresa" type="text" required name="firma_adresa" placeholder="Ulica i broj, mesto" maxlength="255" class="login-input"/>
                    <InputError :message="errors.firma_adresa" class="login-error"/>
                </div>

                <p class="auth-description">Vaši podaci za prijavu</p>
            </template>

            <div class="grid gap-2 login-field">
                <Label for="name" class="login-label">Ime</Label>
                <Input id="name" type="text" required autofocus :tabindex="1" autocomplete="name" name="name"
                    placeholder="Puno ime" class="login-input"/>
                <InputError :message="errors.name" class="login-error"/>
            </div>

            <div class="grid gap-2 login-field">
                <Label for="email" class="login-label">E-mail adresa</Label>
                <Input id="email" type="email" required :tabindex="2" autocomplete="email" name="email"
                    placeholder="email@example.com" class="login-input"/>
                <InputError :message="errors.email" class="login-error"/>
            </div>

            <div class="grid gap-2 login-field">
                <Label for="password" class="login-label">Lozinka</Label>
                <PasswordInput id="password" required :tabindex="3" autocomplete="new-password" name="password"
                    placeholder="Lozinka" :passwordrules="passwordRules" class="login-input"/>
                <InputError :message="errors.password" class="login-error"/>
            </div>

            <div class="grid gap-2 login-field">
                <Label for="password_confirmation" class="login-label">Potvrdite lozinku</Label>
                <PasswordInput id="password_confirmation" required :tabindex="4" autocomplete="new-password"
                    name="password_confirmation" placeholder="Potvrdite lozinku" :passwordrules="passwordRules" class="login-input"/>
                <InputError :message="errors.password_confirmation" class="login-error"/>
            </div>

            <Button type="submit" class="mt-2 w-full login-button" tabindex="5" :disabled="processing"
                data-test="register-user-button">
                <Spinner v-if="processing" />
                {{ tipNaloga === 'pravno' ? 'Registruj firmu' : 'Registracija' }}
            </Button>
        </div>

        <div class="text-muted-foreground text-center text-sm login-register">
            Već posedujete nalog?
            <TextLink :href="login()" class="underline underline-offset-4" :tabindex="6">Prijavite se</TextLink>
        </div>
    </Form>
</template>
