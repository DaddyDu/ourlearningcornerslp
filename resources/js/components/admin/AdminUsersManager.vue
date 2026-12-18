<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { MailCheck, MoreHorizontal, Pencil, Plus, Search, Shield, Trash2, UserPlus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import ConfirmDeleteDialog from '@/components/admin/ConfirmDeleteDialog.vue';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { destroy, store, update, verifyEmail } from '@/routes/admin/users';
import type {
    AdminModuleKey,
    AdminModulePermissions,
    AdminPermissionsMap,
    AdminUserItem,
    PaginatedData,
} from '@/types/admin';

const props = defineProps<{
    users: PaginatedData<AdminUserItem>;
    permissions: AdminModulePermissions;
    isSuperAdmin?: boolean;
    initialSearch?: string;
    initialRole?: string;
}>();

const emit = defineEmits<{
    navigate: [params: Record<string, string | number | null>];
}>();

const page = usePage();
const currentUserId = computed(() => (page.props.auth?.user as { id?: number } | undefined)?.id ?? 0);

const moduleDefinitions: Array<{ key: AdminModuleKey; label: string; actions: Array<'read' | 'write' | 'update' | 'delete'> }> = [
    { key: 'overview', label: 'Overview', actions: ['read'] },
    { key: 'reviews', label: 'Registrations & Reviews', actions: ['read', 'update'] },
    { key: 'workshops', label: 'Workshops & Sessions', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'materials', label: 'Materials & Recordings', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'orders', label: 'Orders & Payments', actions: ['read', 'update'] },
    { key: 'forms', label: 'Screening Form Builder', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'social_links', label: 'Social Media Links', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'faqs', label: 'Frequently Asked Questions', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'parent_access', label: 'Parent Access (Password Reset)', actions: ['read', 'update'] },
    { key: 'users', label: 'Users & Access', actions: ['read', 'write', 'update', 'delete'] },
    { key: 'activity_logs', label: 'Activity Logs', actions: ['read'] },
];

function emptyPermissions(): AdminPermissionsMap {
    return {
        overview: { read: true, write: false, update: false, delete: false },
        reviews: { read: false, write: false, update: false, delete: false },
        workshops: { read: false, write: false, update: false, delete: false },
        materials: { read: false, write: false, update: false, delete: false },
        orders: { read: false, write: false, update: false, delete: false },
        forms: { read: false, write: false, update: false, delete: false },
        social_links: { read: false, write: false, update: false, delete: false },
        faqs: { read: false, write: false, update: false, delete: false },
        parent_access: { read: false, write: false, update: false, delete: false },
        users: { read: false, write: false, update: false, delete: false },
        activity_logs: { read: false, write: false, update: false, delete: false },
    };
}

function clonePermissions(source: AdminPermissionsMap | null): AdminPermissionsMap {
    const base = emptyPermissions();
    if (!source) {
        return base;
    }

    for (const def of moduleDefinitions) {
        base[def.key] = {
            read: Boolean(source[def.key]?.read),
            write: Boolean(source[def.key]?.write),
            update: Boolean(source[def.key]?.update),
            delete: Boolean(source[def.key]?.delete),
        };
    }

    return base;
}

const searchQuery = ref(props.initialSearch ?? '');
const roleFilter = ref(props.initialRole ?? 'all');

let searchTimeout: ReturnType<typeof setTimeout> | null = null;
watch(searchQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }
    searchTimeout = setTimeout(() => {
        emit('navigate', { user_search: value.trim(), users_page: 1 });
    }, 250);
});

watch(roleFilter, (value) => {
    emit('navigate', { user_role: value, users_page: 1 });
});

const createOpen = ref(false);
const createForm = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'admin' as 'admin' | 'parent',
    password: '',
    password_confirmation: '',
    is_super_admin: false,
    admin_permissions: emptyPermissions(),
});

function openCreateModal(): void {
    createForm.reset();
    createForm.role = 'admin';
    createForm.is_super_admin = false;
    createForm.admin_permissions = emptyPermissions();
    createForm.clearErrors();
    createOpen.value = true;
}

function submitCreate(): void {
    createForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const editingUser = ref<AdminUserItem | null>(null);
const editForm = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'admin' as 'admin' | 'parent',
    password: '',
    password_confirmation: '',
    is_super_admin: false,
    admin_permissions: emptyPermissions(),
});

function openEditModal(user: AdminUserItem): void {
    editingUser.value = user;
    editForm.name = user.name;
    editForm.email = user.email;
    editForm.phone = user.phone ?? '';
    editForm.role = user.role;
    editForm.password = '';
    editForm.password_confirmation = '';
    editForm.is_super_admin = user.is_super_admin;
    editForm.admin_permissions = clonePermissions(user.admin_permissions);
    editForm.clearErrors();
}

function submitEdit(): void {
    if (!editingUser.value) {
        return;
    }

    editForm.put(update.url(editingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editingUser.value = null;
        },
    });
}

const deleteForm = useForm({});
const deletingUser = ref<AdminUserItem | null>(null);

function confirmDelete(): void {
    if (!deletingUser.value) {
        return;
    }

    deleteForm.delete(destroy.url(deletingUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            deletingUser.value = null;
        },
    });
}

function toggleModuleAction(
    target: AdminPermissionsMap,
    moduleKey: AdminModuleKey,
    action: 'read' | 'write' | 'update' | 'delete',
    checked: boolean,
): void {
    target[moduleKey][action] = checked;
    if (checked && action !== 'read') {
        target[moduleKey].read = true;
    }
    if (!checked && action === 'read') {
        target[moduleKey].write = false;
        target[moduleKey].update = false;
        target[moduleKey].delete = false;
    }
}

function summarizeAccess(user: AdminUserItem): string {
    if (user.role !== 'admin') {
        return 'Parent Portal';
    }
    if (user.is_super_admin || !user.admin_permissions) {
        return 'Super Admin (Full Access)';
    }

    const readable = moduleDefinitions
        .filter((def) => user.admin_permissions?.[def.key]?.read)
        .map((def) => def.label.split(' ')[0]);

    return readable.length > 0 ? readable.join(', ') : 'No pages enabled';
}

const verifyEmailForm = useForm({});

function verifyUserEmail(userId: number): void {
    verifyEmailForm.post(verifyEmail.url(userId), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="overflow-hidden rounded-3xl border border-[#DCE7F0] bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E2ECF4] px-6 py-5">
            <div>
                <h2 class="text-lg font-bold text-[#1A3668]">Users &amp; Co-Admin Access</h2>
                <p class="text-xs text-[#475569]">
                    Add co-admins and control Read, Write, Update, and Delete access per admin page.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-3 h-3.5 w-3.5 text-[#64748B]" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search name or email..."
                        class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] py-1.5 pr-3 pl-8 text-xs text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                    />
                </div>
                <select
                    v-model="roleFilter"
                    class="rounded-xl border border-[#DCE7F0] bg-[#F4F8FB] px-3 py-1.5 text-xs font-medium text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                >
                    <option value="all">All Roles</option>
                    <option value="admin">Admins &amp; Co-Admins</option>
                    <option value="parent">Parents</option>
                </select>
                <button
                    v-if="permissions.write"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-[#D42667]"
                    @click="openCreateModal"
                >
                    <UserPlus class="h-3.5 w-3.5" />
                    <span>Add User / Co-Admin</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E2ECF4] bg-[#F4F8FB] text-xs font-semibold text-[#64748B] uppercase">
                    <tr>
                        <th class="px-5 py-3">User</th>
                        <th class="px-5 py-3">Role</th>
                        <th class="px-5 py-3">Access Scope</th>
                        <th class="px-5 py-3">Created</th>
                        <th v-if="permissions.update || permissions.delete" class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2ECF4]">
                    <tr v-for="item in users.data" :key="item.id" class="transition hover:bg-[#F4F8FB]/60">
                        <td class="px-5 py-3.5">
                            <p class="font-semibold text-[#1A3668]">{{ item.name }}</p>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span class="text-xs text-[#64748B]">{{ item.email }}</span>
                                <span
                                    class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                    :class="
                                        item.email_verified
                                            ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                            : 'bg-amber-100 text-amber-800'
                                    "
                                >
                                    {{ item.email_verified ? 'Verified' : 'Unverified' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5">
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="
                                    item.role === 'admin'
                                        ? 'bg-[#E6F7F7] text-[#0EA5A4]'
                                        : 'bg-[#F4F8FB] text-[#475569]'
                                "
                            >
                                <Shield v-if="item.role === 'admin'" class="h-3 w-3" />
                                {{ item.role === 'admin' ? (item.is_super_admin ? 'Super Admin' : 'Co-Admin') : 'Parent' }}
                            </span>
                        </td>
                        <td class="max-w-xs truncate px-5 py-3.5 text-xs text-[#475569]">
                            {{ summarizeAccess(item) }}
                        </td>
                        <td class="px-5 py-3.5 text-xs text-[#64748B]">
                            {{ item.created_at ?? '—' }}
                        </td>
                        <td v-if="permissions.update || permissions.delete" class="px-5 py-3.5 text-right">
                            <div class="inline-flex items-center justify-end gap-2">
                                <button
                                    v-if="isSuperAdmin && !item.email_verified"
                                    type="button"
                                    :disabled="verifyEmailForm.processing"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-[#0EA5A4] px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-[#0D9493] disabled:opacity-60"
                                    @click="verifyUserEmail(item.id)"
                                >
                                    <MailCheck class="h-3.5 w-3.5" />
                                    <span>Verify Email</span>
                                </button>
                                <DropdownMenu>
                                    <DropdownMenuTrigger as-child>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-[#64748B] transition hover:bg-[#F4F8FB] hover:text-[#1A3668]"
                                            aria-label="User actions"
                                        >
                                            <MoreHorizontal class="h-4 w-4" />
                                        </button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent align="end" class="w-44">
                                        <DropdownMenuItem
                                            v-if="isSuperAdmin && !item.email_verified"
                                            @click="verifyUserEmail(item.id)"
                                        >
                                            <MailCheck class="mr-2 h-3.5 w-3.5 text-[#0EA5A4]" />
                                            Verify Email
                                        </DropdownMenuItem>
                                        <DropdownMenuItem v-if="permissions.update" @click="openEditModal(item)">
                                            <Pencil class="mr-2 h-3.5 w-3.5" />
                                            Edit &amp; Permissions
                                        </DropdownMenuItem>
                                        <DropdownMenuSeparator v-if="permissions.update && permissions.delete && item.id !== currentUserId" />
                                        <DropdownMenuItem
                                            v-if="permissions.delete && item.id !== currentUserId"
                                            class="text-red-600 focus:text-red-600"
                                            @click="deletingUser = item"
                                        >
                                            <Trash2 class="mr-2 h-3.5 w-3.5" />
                                            Delete User
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <AdminPagination
            :current-page="users.current_page"
            :last-page="users.last_page"
            :from="users.from"
            :to="users.to"
            :total="users.total"
            item-label="users"
            @change="emit('navigate', { users_page: $event })"
        />

        <!-- Create User / Co-Admin Dialog -->
        <Dialog :open="createOpen" @update:open="createOpen = $event">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Add User / Co-Admin</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        Create a new account and configure page-level Read, Write, Update, and Delete permissions.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Full Name</label>
                            <input
                                v-model="createForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="createForm.errors.name" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Email</label>
                            <input
                                v-model="createForm.email"
                                type="email"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="createForm.errors.email" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Phone (Optional)</label>
                            <input
                                v-model="createForm.phone"
                                type="text"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="createForm.errors.phone" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Account Role</label>
                            <select
                                v-model="createForm.role"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="admin">Admin / Co-Admin</option>
                                <option value="parent">Parent / Customer</option>
                            </select>
                            <InputError class="mt-1" :message="createForm.errors.role" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Password</label>
                            <input
                                v-model="createForm.password"
                                type="password"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="createForm.errors.password" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Confirm Password</label>
                            <input
                                v-model="createForm.password_confirmation"
                                type="password"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                    </div>

                    <div v-if="createForm.role === 'admin'" class="space-y-3 rounded-2xl border border-[#DCE7F0] bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#1A3668]">Admin Page Access</p>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#0EA5A4]">
                                <input v-model="createForm.is_super_admin" type="checkbox" class="accent-[#0EA5A4]" />
                                <span>Super Admin (Full Access)</span>
                            </label>
                        </div>

                        <div v-if="!createForm.is_super_admin" class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#E2ECF4] text-[#64748B]">
                                    <tr>
                                        <th class="py-2 pr-3">Page / Module</th>
                                        <th class="px-2 py-2 text-center">Read</th>
                                        <th class="px-2 py-2 text-center">Write</th>
                                        <th class="px-2 py-2 text-center">Update</th>
                                        <th class="px-2 py-2 text-center">Delete</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2ECF4]">
                                    <tr v-for="mod in moduleDefinitions" :key="mod.key">
                                        <td class="py-2 pr-3 font-medium text-[#1A3668]">{{ mod.label }}</td>
                                        <td v-for="action in (['read', 'write', 'update', 'delete'] as const)" :key="action" class="px-2 py-2 text-center">
                                            <input
                                                v-if="mod.actions.includes(action)"
                                                type="checkbox"
                                                class="accent-[#0EA5A4]"
                                                :checked="createForm.admin_permissions[mod.key][action]"
                                                @change="toggleModuleAction(createForm.admin_permissions, mod.key, action, ($event.target as HTMLInputElement).checked)"
                                            />
                                            <span v-else class="text-[#CBD5E1]">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="createOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="inline-flex items-center gap-1.5 rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            <Plus class="h-3.5 w-3.5" />
                            <span>{{ createForm.processing ? 'Creating...' : 'Create Account' }}</span>
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Edit User & Permissions Dialog -->
        <Dialog :open="editingUser !== null" @update:open="(open) => !open && (editingUser = null)">
            <DialogContent class="max-h-[90vh] overflow-y-auto border-[#DCE7F0] bg-[#F4F8FB] sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle class="text-[#1A3668]">Edit User &amp; Permissions</DialogTitle>
                    <DialogDescription class="text-xs text-[#475569]">
                        {{ editingUser?.email }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Full Name</label>
                            <input
                                v-model="editForm.name"
                                type="text"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.name" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Email</label>
                            <input
                                v-model="editForm.email"
                                type="email"
                                required
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.email" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Phone (Optional)</label>
                            <input
                                v-model="editForm.phone"
                                type="text"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.phone" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Account Role</label>
                            <select
                                v-model="editForm.role"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            >
                                <option value="admin">Admin / Co-Admin</option>
                                <option value="parent">Parent / Customer</option>
                            </select>
                            <InputError class="mt-1" :message="editForm.errors.role" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">New Password (Optional)</label>
                            <input
                                v-model="editForm.password"
                                type="password"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                            <InputError class="mt-1" :message="editForm.errors.password" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-[#1A3668]">Confirm New Password</label>
                            <input
                                v-model="editForm.password_confirmation"
                                type="password"
                                class="w-full rounded-xl border border-[#DCE7F0] bg-white px-3 py-2 text-sm text-[#1A3668] focus:border-[#0EA5A4] focus:outline-none"
                            />
                        </div>
                    </div>

                    <div v-if="editForm.role === 'admin'" class="space-y-3 rounded-2xl border border-[#DCE7F0] bg-white p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-xs font-bold text-[#1A3668]">Admin Page Access</p>
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#0EA5A4]">
                                <input v-model="editForm.is_super_admin" type="checkbox" class="accent-[#0EA5A4]" />
                                <span>Super Admin (Full Access)</span>
                            </label>
                        </div>
                        <InputError :message="editForm.errors.admin_permissions" />

                        <div v-if="!editForm.is_super_admin" class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-[#E2ECF4] text-[#64748B]">
                                    <tr>
                                        <th class="py-2 pr-3">Page / Module</th>
                                        <th class="px-2 py-2 text-center">Read</th>
                                        <th class="px-2 py-2 text-center">Write</th>
                                        <th class="px-2 py-2 text-center">Update</th>
                                        <th class="px-2 py-2 text-center">Delete</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2ECF4]">
                                    <tr v-for="mod in moduleDefinitions" :key="mod.key">
                                        <td class="py-2 pr-3 font-medium text-[#1A3668]">{{ mod.label }}</td>
                                        <td v-for="action in (['read', 'write', 'update', 'delete'] as const)" :key="action" class="px-2 py-2 text-center">
                                            <input
                                                v-if="mod.actions.includes(action)"
                                                type="checkbox"
                                                class="accent-[#0EA5A4]"
                                                :checked="editForm.admin_permissions[mod.key][action]"
                                                @change="toggleModuleAction(editForm.admin_permissions, mod.key, action, ($event.target as HTMLInputElement).checked)"
                                            />
                                            <span v-else class="text-[#CBD5E1]">—</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <DialogFooter class="gap-2">
                        <button
                            type="button"
                            class="rounded-full border border-[#DCE7F0] bg-white px-4 py-2 text-xs font-semibold text-[#1A3668] hover:border-[#0EA5A4] hover:text-[#0EA5A4]"
                            @click="editingUser = null"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-full bg-[#E93578] px-5 py-2 text-xs font-semibold text-white hover:bg-[#D42667] disabled:opacity-60"
                        >
                            {{ editForm.processing ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteDialog
            :open="deletingUser !== null"
            title="Delete User"
            :description="`Are you sure you want to delete ${deletingUser?.name ?? ''}? This action cannot be undone.`"
            :processing="deleteForm.processing"
            @update:open="(open) => !open && (deletingUser = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
