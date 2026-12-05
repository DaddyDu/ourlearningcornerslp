<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <div>
            <h2 class="text-lg font-bold text-[#1A3668]">Profile</h2>
            <p class="text-xs text-[#475569]">Update your name and email address.</p>
        </div>

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-5"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-1.5">
                <Label for="name" class="text-xs font-semibold text-[#1A3668]">Name</Label>
                <Input
                    id="name"
                    class="mt-0.5 block w-full rounded-xl border-[#DCE7F0] bg-[#F4F8FB] text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/20"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-1" :message="errors.name" />
            </div>

            <div class="grid gap-1.5">
                <Label for="email" class="text-xs font-semibold text-[#1A3668]">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-0.5 block w-full rounded-xl border-[#DCE7F0] bg-[#F4F8FB] text-[#1A3668] placeholder:text-[#94A3B8] focus-visible:border-[#0EA5A4] focus-visible:ring-[#0EA5A4]/20"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-1" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-2 text-sm text-[#475569]">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="font-semibold text-[#0EA5A4] underline underline-offset-4 hover:text-[#0B8382]"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-[#0EA5A4]"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-profile-button"
                    class="rounded-full bg-[#E93578] px-6 text-white hover:bg-[#D42667]"
                >
                    Save
                </Button>
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
