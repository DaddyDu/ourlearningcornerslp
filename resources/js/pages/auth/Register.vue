<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { KeyRound, Mail, User, UserPlus } from '@lucide/vue';
import JoyfulAuthShell from '@/components/auth/JoyfulAuthShell.vue';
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
</script>

<template>
    <Head title="Register" />

    <JoyfulAuthShell
        mode="register"
        panel-title="Already With Us?"
        panel-subtitle="Sign in to view your cohort group, live Zoom links, replays, and saved resources."
        panel-cta-label="Log In"
        :panel-cta-href="login.url()"
    >
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-[#1A3668]">
                Create Your Parent Account
            </h1>
            <p class="mt-1 text-sm text-[#475569]">
                Join Our Learning Corner and start your child’s communication journey.
            </p>
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password', 'password_confirmation']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-4">
                <div class="grid gap-1.5">
                    <Label for="name" class="text-xs font-semibold text-[#1A3668]">
                        Full name
                    </Label>
                    <div class="relative">
                        <User class="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-[#64748B]" />
                        <Input
                            id="name"
                            type="text"
                            required
                            v-focus
                            :tabindex="1"
                            autocomplete="name"
                            name="name"
                            placeholder="Maria Santos"
                            class="h-11 rounded-xl border-[#DCE7F0] bg-[#F4F8FB] pl-10 text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/25"
                        />
                    </div>
                    <InputError :message="errors.name" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="email" class="text-xs font-semibold text-[#1A3668]">
                        Email address
                    </Label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-[#64748B]" />
                        <Input
                            id="email"
                            type="email"
                            required
                            :tabindex="2"
                            autocomplete="email"
                            name="email"
                            placeholder="parent@example.com"
                            class="h-11 rounded-xl border-[#DCE7F0] bg-[#F4F8FB] pl-10 text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/25"
                        />
                    </div>
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="password" class="text-xs font-semibold text-[#1A3668]">
                        Password
                    </Label>
                    <div class="relative">
                        <KeyRound class="pointer-events-none absolute top-3 left-3.5 z-10 h-4 w-4 text-[#64748B]" />
                        <PasswordInput
                            id="password"
                            required
                            :tabindex="3"
                            autocomplete="new-password"
                            name="password"
                            placeholder="Create a password"
                            :passwordrules="passwordRules"
                            class="h-11 rounded-xl border-[#DCE7F0] bg-[#F4F8FB] pl-10 text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/25"
                        />
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="password_confirmation" class="text-xs font-semibold text-[#1A3668]">
                        Confirm password
                    </Label>
                    <div class="relative">
                        <KeyRound class="pointer-events-none absolute top-3 left-3.5 z-10 h-4 w-4 text-[#64748B]" />
                        <PasswordInput
                            id="password_confirmation"
                            required
                            :tabindex="4"
                            autocomplete="new-password"
                            name="password_confirmation"
                            placeholder="Confirm your password"
                            :passwordrules="passwordRules"
                            class="h-11 rounded-xl border-[#DCE7F0] bg-[#F4F8FB] pl-10 text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/25"
                        />
                    </div>
                    <InputError :message="errors.password_confirmation" />
                </div>

                <Button
                    type="submit"
                    class="mt-2 h-11 w-full rounded-full bg-[#E93578] text-sm font-semibold text-white shadow-sm transition hover:bg-[#D42667]"
                    tabindex="5"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    <UserPlus v-else class="mr-1.5 h-4 w-4" />
                    Create account
                </Button>
            </div>

            <div class="text-center text-sm text-[#475569] lg:hidden">
                Already have an account?
                <TextLink
                    :href="login()"
                    class="font-semibold text-[#0EA5A4] underline underline-offset-4"
                    :tabindex="6"
                >
                    Log in
                </TextLink>
            </div>
        </Form>
    </JoyfulAuthShell>
</template>
