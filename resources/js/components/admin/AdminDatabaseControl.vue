<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { AlertTriangle, Database, Download, ShieldAlert, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { dump, truncate } from '@/routes/admin/database';
import type { AdminDatabaseTableItem } from '@/types/admin';

const props = defineProps<{
    tables: AdminDatabaseTableItem[];
}>();

const selectedTables = ref<string[]>([]);
const confirmAction = ref<'dump' | 'truncate' | null>(null);
const dumpFormRef = ref<HTMLFormElement | null>(null);
const page = usePage();

const csrfToken = computed(() => {
    const propsToken = (page.props as Record<string, unknown>).csrf_token;
    if (typeof propsToken === 'string') {
        return propsToken;
    }

    if (typeof document !== 'undefined') {
        return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
    }

    return '';
});

const allSelected = computed(
    () => props.tables.length > 0 && selectedTables.value.length === props.tables.length,
);

const selectedTableItems = computed(() =>
    props.tables.filter((t) => selectedTables.value.includes(t.name)),
);

function toggleSelectAll(): void {
    if (allSelected.value) {
        selectedTables.value = [];
    } else {
        selectedTables.value = props.tables.map((t) => t.name);
    }
}

const truncateForm = useForm({
    tables: [] as string[],
});

function executeTruncate(): void {
    truncateForm.tables = [...selectedTables.value];
    truncateForm.post(truncate.url(), {
        preserveScroll: true,
        onSuccess: () => {
            confirmAction.value = null;
            selectedTables.value = [];
        },
    });
}

function executeDump(): void {
    dumpFormRef.value?.submit();
    confirmAction.value = null;
}
</script>

<template>
    <div class="space-y-6">
        <div class="overflow-hidden rounded-3xl border border-[#E8E2D6] bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#F0EBE1] px-6 py-5">
                <div class="flex items-center gap-2.5">
                    <Database class="h-5 w-5 text-[#2F6F65]" />
                    <div>
                        <h2 class="text-lg font-bold text-[#1F2D2B]">Database Control</h2>
                        <p class="text-xs text-[#52635E]">
                            Super-admin utility to export a JSON dump or truncate selected tables to refresh data.
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        :disabled="selectedTables.length === 0"
                        class="inline-flex items-center gap-1.5 rounded-full border border-[#C9D8D3] bg-[#E7F1EE] px-4 py-2 text-xs font-semibold text-[#2F6F65] transition hover:bg-[#D5E7E2] disabled:cursor-not-allowed disabled:opacity-45"
                        @click="confirmAction = 'dump'"
                    >
                        <Download class="h-3.5 w-3.5" />
                        <span>Dump Selected ({{ selectedTables.length }})</span>
                    </button>

                    <button
                        type="button"
                        :disabled="selectedTables.length === 0"
                        class="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-45"
                        @click="confirmAction = 'truncate'"
                    >
                        <Trash2 class="h-3.5 w-3.5" />
                        <span>Truncate Selected ({{ selectedTables.length }})</span>
                    </button>
                </div>
            </div>

            <div class="border-b border-[#F0EBE1] bg-[#FDFBF7] px-6 py-3 text-xs text-[#52635E]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5">
                        <ShieldAlert class="h-3.5 w-3.5 text-[#D96B43]" />
                        Protected system tables (<code>users</code>, <code>sessions</code>, <code>migrations</code>) are excluded to prevent lockouts.
                    </span>

                    <button
                        type="button"
                        class="font-semibold text-[#2F6F65] hover:underline"
                        @click="toggleSelectAll"
                    >
                        {{ allSelected ? 'Deselect All' : 'Select All Tables' }}
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#F0EBE1] bg-[#F7F3EA]/70 text-xs font-semibold text-[#5A6D68] uppercase">
                        <tr>
                            <th class="w-12 px-5 py-3">
                                <input
                                    type="checkbox"
                                    class="accent-[#2F6F65]"
                                    :checked="allSelected"
                                    aria-label="Select all tables"
                                    @change="toggleSelectAll"
                                />
                            </th>
                            <th class="px-5 py-3">Table</th>
                            <th class="px-5 py-3">Description</th>
                            <th class="px-5 py-3 text-right">Rows</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0EBE1]">
                        <tr
                            v-for="table in tables"
                            :key="table.name"
                            class="transition hover:bg-[#FDFBF7]"
                        >
                            <td class="px-5 py-3.5">
                                <input
                                    v-model="selectedTables"
                                    type="checkbox"
                                    :value="table.name"
                                    class="accent-[#2F6F65]"
                                    :aria-label="`Select ${table.name}`"
                                />
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-[#1F2D2B]">{{ table.label }}</p>
                                <p class="font-mono text-xs text-[#6B7B76]">{{ table.name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-[#52635E]">
                                {{ table.description }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs font-semibold text-[#1F2D2B]">
                                {{ table.rows.toLocaleString() }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Hidden form for file download on dump -->
        <form ref="dumpFormRef" method="POST" :action="dump.url()" class="hidden">
            <input type="hidden" name="_token" :value="csrfToken" />
            <input
                v-for="name in selectedTables"
                :key="name"
                type="hidden"
                name="tables[]"
                :value="name"
            />
        </form>

        <!-- Confirmation Dialog for Dump or Truncate -->
        <Dialog :open="confirmAction !== null" @update:open="(open) => !open && (confirmAction = null)">
            <DialogContent class="border-[#E8E2D6] bg-[#FDFBF7] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 text-[#1F2D2B]">
                        <AlertTriangle
                            class="h-5 w-5"
                            :class="confirmAction === 'truncate' ? 'text-red-600' : 'text-[#2F6F65]'"
                        />
                        <span>
                            {{ confirmAction === 'truncate' ? 'Confirm Table Truncation' : 'Confirm Database Dump' }}
                        </span>
                    </DialogTitle>
                    <DialogDescription class="text-xs text-[#52635E]">
                        <template v-if="confirmAction === 'truncate'">
                            This will permanently delete all rows in the selected tables below. This action cannot be undone.
                        </template>
                        <template v-else>
                            This will export and download a JSON snapshot of the selected tables below.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div class="max-h-56 space-y-1.5 overflow-y-auto rounded-2xl border border-[#E8E2D6] bg-white p-3 text-xs">
                    <div
                        v-for="item in selectedTableItems"
                        :key="item.name"
                        class="flex items-center justify-between py-1"
                    >
                        <span class="font-mono font-semibold text-[#1F2D2B]">{{ item.name }}</span>
                        <span class="text-[#52635E]">{{ item.rows.toLocaleString() }} rows</span>
                    </div>
                </div>

                <DialogFooter class="gap-2">
                    <button
                        type="button"
                        class="rounded-full border border-[#DCD5C8] bg-white px-4 py-2 text-xs font-semibold text-[#3B4C48] hover:bg-[#F7F3EA]"
                        @click="confirmAction = null"
                    >
                        Cancel
                    </button>
                    <button
                        v-if="confirmAction === 'dump'"
                        type="button"
                        class="rounded-full bg-[#2F6F65] px-5 py-2 text-xs font-semibold text-white hover:bg-[#24584F]"
                        @click="executeDump"
                    >
                        Yes, Download Dump
                    </button>
                    <button
                        v-else-if="confirmAction === 'truncate'"
                        type="button"
                        :disabled="truncateForm.processing"
                        class="rounded-full bg-red-600 px-5 py-2 text-xs font-semibold text-white hover:bg-red-700 disabled:opacity-60"
                        @click="executeTruncate"
                    >
                        {{ truncateForm.processing ? 'Truncating...' : 'Yes, Truncate Tables' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
