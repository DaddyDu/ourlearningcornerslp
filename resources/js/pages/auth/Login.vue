<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { KeyRound, LogIn, Mail } from '@lucide/vue';
import JoyfulAuthShell from '@/components/auth/JoyfulAuthShell.vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <JoyfulAuthShell
        mode="login"
        panel-title="Welcome Back!"
        panel-subtitle="Enter your details to access your Parent Portal, Zoom sessions, and home-strategy handouts."
        panel-cta-label="Sign Up"
        :panel-cta-href="register.url()"
    >
        <div class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-[#1F2D2B]">
                Parent &amp; Clinician Login
            </h1>
            <p class="mt-1 text-sm text-[#52635E]">
                Sign in to continue your family’s workshop journey.
            </p>
        </div>

        <div
            v-if="status"
            class="mb-4 rounded-2xl border border-[#B9D8CF] bg-[#E7F1EE] px-4 py-3 text-sm font-medium text-[#24584F]"
        >
            {{ status }}
        </div>

        <PasskeyVerify />

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-5"
        >
            <div class="grid gap-5">
                <div class="grid gap-1.5">
                    <Label for="email" class="text-xs font-semibold text-[#3B4C48]">
                        Email address
                    </Label>
                    <div class="relative">
                        <Mail class="pointer-events-none absolute top-3 left-3.5 h-4 w-4 text-[#5A6D68]" />
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            v-focus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="parent@example.com"
                            class="h-11 rounded-xl border-[#DCD5C8] bg-[#FDFBF7] pl-10 focus-visible:border-[#2F6F65] focus-visible:ring-[#2F6F65]/25"
                        />
                    </div>
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between">
                        <Label for="password" class="text-xs font-semibold text-[#3B4C48]">
                            Password
                        </Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-xs font-semibold text-[#2F6F65] hover:underline"
                            :tabindex="5"
                        >
                            Forgot your password?
                        </TextLink>
                    </div>
                    <div class="relative">
                        <KeyRound class="pointer-events-none absolute top-3 left-3.5 z-10 h-4 w-4 text-[#5A6D68]" />
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            class="h-11 rounded-xl border-[#DCD5C8] bg-[#FDFBF7] pl-10 focus-visible:border-[#2F6F65] focus-visible:ring-[#2F6F65]/25"
                        />
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-2.5 text-sm text-[#52635E]">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    class="mt-1 h-11 w-full rounded-full bg-[#D96B43] text-sm font-semibold text-white shadow-sm transition hover:bg-[#C35A34]"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    <LogIn v-else class="mr-1.5 h-4 w-4" />
                    Log in
                </Button>
            </div>

            <div class="text-center text-sm text-[#52635E] lg:hidden">
                Don’t have an account?
                <TextLink :href="register()" :tabindex="5" class="font-semibold text-[#2F6F65]">
                    Sign up
                </TextLink>
            </div>
        </Form>
    </JoyfulAuthShell>
</template>
