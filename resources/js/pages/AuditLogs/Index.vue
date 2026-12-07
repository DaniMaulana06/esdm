<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { DateFormatter, getLocalTimeZone, parseDate, type DateValue } from '@internationalized/date';
import { computed, ref, shallowRef } from 'vue';
import { route } from 'ziggy-js';

import AppLayout from '@/layouts/AppLayout.vue';
import { BreadcrumbItem } from '@/types';

import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Pagination, PaginationContent, PaginationEllipsis, PaginationItem, PaginationNext, PaginationPrevious } from '@/components/ui/pagination';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

import { CalendarIcon, Eye, RotateCw, Search } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Audit Log',
        href: route('audit-logs.index'),
    },
];

interface AuditLogUser {
    id: number;
    name: string;
    email: string;
    role: string;
}

interface AuditLog {
    id: number;
    action: string;
    auditable_type: string | null;
    auditable_id: number | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    ip_address: string | null;
    user_agent: string | null;
    created_at: string;
    user: AuditLogUser | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginationData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

const props = defineProps<{
    logs: PaginationData<AuditLog>;
    actions: string[];
    filters: {
        search?: string;
        action?: string;
        dari?: string;
        sampai?: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const selectedAction = ref(props.filters.action || 'all');

const parseTanggal = (value?: string): DateValue | undefined => {
    if (!value) {
        return undefined;
    }

    try {
        return parseDate(value);
    } catch {
        return undefined;
    }
};

const dateFormatter = new DateFormatter('id-ID', { dateStyle: 'medium' });

const formatTanggal = (value?: DateValue): string => (value ? dateFormatter.format(value.toDate(getLocalTimeZone())) : 'Pilih tanggal');

const dari = shallowRef<DateValue | undefined>(parseTanggal(props.filters.dari));
const sampai = shallowRef<DateValue | undefined>(parseTanggal(props.filters.sampai));

const currentQuery = () => ({
    search: search.value.trim() || undefined,
    action: selectedAction.value === 'all' ? undefined : selectedAction.value,
    dari: dari.value?.toString() || undefined,
    sampai: sampai.value?.toString() || undefined,
});

const applyFilter = () => {
    router.get(route('audit-logs.index'), currentQuery(), {
        preserveState: false,
        preserveScroll: true,
        replace: true,
    });
};

const resetFilter = () => {
    search.value = '';
    selectedAction.value = 'all';
    dari.value = undefined;
    sampai.value = undefined;
    router.get(
        route('audit-logs.index'),
        {},
        {
            preserveState: false,
            preserveScroll: true,
            replace: true,
        },
    );
};

const goToPage = (page: number) => {
    if (page < 1 || page > props.logs.last_page || page === props.logs.current_page) {
        return;
    }

    router.get(
        route('audit-logs.index'),
        {
            ...currentQuery(),
            page,
        },
        {
            preserveState: true,
            preserveScroll: true,
        },
    );
};

const formatDateTime = (value: string): string => {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
};

const actionLabel = (action: string): string => {
    const labels: Record<string, string> = {
        APPROVE_REVISI_LAPORAN_HARIAN: 'Setujui Revisi Laporan Harian',
        REJECT_REVISI_LAPORAN_HARIAN: 'Tolak Revisi Laporan Harian',
        UPDATE_LAPORAN_HARIAN: 'Ubah Laporan Harian',
        CREATE_LAPORAN_HARIAN: 'Buat Laporan Harian',
        DELETE_LAPORAN_HARIAN: 'Hapus Laporan Harian',
    };

    return (
        labels[action] ??
        action
            .replaceAll('_', ' ')
            .toLowerCase()
            .replace(/\b\w/g, (char) => char.toUpperCase())
    );
};

const actionBadgeClass = (action: string): string => {
    if (action.includes('APPROVE')) {
        return 'bg-emerald-100 text-emerald-700';
    }

    if (action.includes('REJECT') || action.includes('DELETE')) {
        return 'bg-red-100 text-red-700';
    }

    if (action.includes('CREATE')) {
        return 'bg-blue-100 text-blue-700';
    }

    if (action.includes('UPDATE') || action.includes('EDIT')) {
        return 'bg-amber-100 text-amber-700';
    }

    return 'bg-slate-100 text-slate-700';
};

const auditableLabel = (log: AuditLog): string => {
    if (!log.auditable_type) {
        return '-';
    }

    const shortName = log.auditable_type.split('\\').pop() ?? log.auditable_type;

    return log.auditable_id ? `${shortName} #${log.auditable_id}` : shortName;
};

const formatValue = (value: unknown): string => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'object') {
        return JSON.stringify(value, null, 2);
    }

    return String(value);
};

const changedFields = (log: AuditLog): string[] => {
    const before = log.old_values ?? {};
    const after = log.new_values ?? {};

    return Array.from(new Set([...Object.keys(before), ...Object.keys(after)])).filter(
        (field) => formatValue(before[field]) !== formatValue(after[field]),
    );
};

const showDetailDialog = ref(false);
const selectedLog = ref<AuditLog | null>(null);

const openDetail = (log: AuditLog) => {
    selectedLog.value = log;
    showDetailDialog.value = true;
};

const diffRows = computed(() => {
    const log = selectedLog.value;

    if (!log) {
        return [];
    }

    const before = log.old_values ?? {};
    const after = log.new_values ?? {};

    return changedFields(log).map((field) => ({
        field,
        before: formatValue(before[field]),
        after: formatValue(after[field]),
    }));
});
</script>

<template>
    <Head title="Audit Log" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="py-6">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <!-- Header -->
                <div class="mb-6">
                    <h2 class="text-xl font-semibold text-gray-800">Audit Log</h2>

                    <p class="mt-1 text-sm text-gray-600">Riwayat perubahan data beserta pelaku, waktu, dan nilai sebelum/sesudah.</p>
                </div>

                <!-- Filter -->
                <Card class="mb-6 py-4">
                    <CardContent>
                        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <Label for="search" class="mb-2 block text-sm font-medium text-gray-700"> Pencarian </Label>
                                <Input
                                    id="search"
                                    v-model="search"
                                    type="text"
                                    placeholder="Aksi, jenis data, pengguna..."
                                    @keyup.enter="applyFilter"
                                />
                            </div>

                            <div>
                                <Label class="mb-2 block text-sm font-medium text-gray-700"> Aksi </Label>
                                <Select v-model="selectedAction">
                                    <SelectTrigger class="w-full">
                                        <SelectValue placeholder="Pilih aksi" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all"> Semua Aksi </SelectItem>
                                        <SelectItem v-for="action in props.actions" :key="action" :value="action">
                                            {{ actionLabel(action) }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div>
                                <Label class="mb-2 block text-sm font-medium text-gray-700"> Dari Tanggal </Label>
                                <Popover>
                                    <PopoverTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            class="w-full justify-start text-left font-normal"
                                            :class="!dari && 'text-muted-foreground'"
                                        >
                                            <CalendarIcon class="mr-2 h-4 w-4" />
                                            {{ formatTanggal(dari) }}
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent class="w-auto p-0" align="start">
                                        <Calendar v-model="dari" locale="id-ID" initial-focus />
                                    </PopoverContent>
                                </Popover>
                            </div>

                            <div>
                                <Label class="mb-2 block text-sm font-medium text-gray-700"> Sampai Tanggal </Label>
                                <Popover>
                                    <PopoverTrigger as-child>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            class="w-full justify-start text-left font-normal"
                                            :class="!sampai && 'text-muted-foreground'"
                                        >
                                            <CalendarIcon class="mr-2 h-4 w-4" />
                                            {{ formatTanggal(sampai) }}
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent class="w-auto p-0" align="start">
                                        <Calendar v-model="sampai" locale="id-ID" initial-focus />
                                    </PopoverContent>
                                </Popover>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end gap-2">
                            <Button type="button" variant="outline" @click="resetFilter">
                                <RotateCw />
                                Reset
                            </Button>

                            <Button type="button" variant="submit" @click="applyFilter">
                                <Search />
                                Terapkan
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <!-- Tabel -->
                <Card>
                    <CardHeader>
                        <CardTitle>Riwayat Perubahan</CardTitle>
                    </CardHeader>

                    <CardContent class="p-3">
                        <div class="overflow-x-auto rounded-lg border bg-white shadow-sm">
                            <table class="w-full min-w-[1100px]">
                                <thead class="border-b bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Waktu</th>
                                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Pengguna</th>
                                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Aksi</th>
                                        <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">Objek</th>
                                        <th class="px-6 py-3 text-center text-sm font-semibold text-gray-700">Perubahan</th>
                                        <!-- <th class="px-6 py-3 text-left text-sm font-semibold text-gray-700">IP</th> -->
                                        <th class="px-6 py-3 text-center text-sm font-semibold text-gray-700">Detail</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-200">
                                    <tr v-for="log in props.logs.data" :key="log.id">
                                        <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {{ formatDateTime(log.created_at) }}
                                        </td>

                                        <td class="px-6 py-4 text-sm">
                                            <div class="font-medium text-gray-900">
                                                {{ log.user?.name ?? 'Sistem' }}
                                            </div>
                                            <div v-if="log.user" class="text-xs text-gray-500">
                                                {{ log.user.email }}
                                            </div>
                                        </td>

                                        <td class="px-6 py-4">
                                            <span
                                                class="inline-flex rounded-full px-3 py-1 text-xs font-medium"
                                                :class="actionBadgeClass(log.action)"
                                            >
                                                {{ actionLabel(log.action) }}
                                            </span>
                                        </td>

                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            {{ auditableLabel(log) }}
                                        </td>

                                        <td class="px-6 py-4 text-center text-sm text-gray-700">
                                            <span v-if="changedFields(log).length > 0">
                                                {{ changedFields(log).length }}
                                                field
                                            </span>
                                            <span v-else class="text-gray-400"> - </span>
                                        </td>

                                        <!-- <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-700">
                                            {{ log.ip_address ?? '-' }}
                                        </td> -->

                                        <td class="px-6 py-4 text-center">
                                            <Button size="sm" variant="outline" @click="openDetail(log)">
                                                <Eye class="h-4 w-4" />
                                                Lihat
                                            </Button>
                                        </td>
                                    </tr>

                                    <tr v-if="props.logs.data.length === 0">
                                        <td colspan="7" class="px-6 py-12 text-center text-sm text-gray-500">Belum ada riwayat perubahan.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                <!-- Pagination -->
                <div v-if="props.logs.last_page > 1" class="grid grid-cols-1 items-center gap-4 px-3 py-3 sm:grid-cols-3">
                    <div class="whitespace-nowrap text-center text-sm text-muted-foreground sm:text-left">
                        Menampilkan
                        <span class="font-semibold text-foreground">
                            {{ props.logs.data.length }}
                        </span>
                        dari
                        <span class="font-semibold text-foreground">
                            {{ props.logs.total }}
                        </span>
                        data
                    </div>

                    <div class="flex justify-center">
                        <Pagination
                            v-slot="{ page: activePage }"
                            :items-per-page="props.logs.per_page"
                            :total="props.logs.total"
                            :page="props.logs.current_page"
                            @update:page="goToPage"
                        >
                            <PaginationContent v-slot="{ items }" class="flex-wrap justify-center">
                                <PaginationPrevious />

                                <template v-for="(item, index) in items" :key="index">
                                    <PaginationItem v-if="item.type === 'page'" :value="item.value" :is-active="item.value === activePage">
                                        {{ item.value }}
                                    </PaginationItem>

                                    <PaginationEllipsis v-else :index="index" />
                                </template>

                                <PaginationNext />
                            </PaginationContent>
                        </Pagination>
                    </div>

                    <div class="hidden sm:block"></div>
                </div>
            </div>
        </div>

        <!-- Dialog detail -->
        <Dialog v-model:open="showDetailDialog">
            <DialogContent class="max-h-[85vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Detail Audit Log</DialogTitle>
                    <DialogDescription> Informasi lengkap perubahan data yang tercatat. </DialogDescription>
                </DialogHeader>

                <template v-if="selectedLog">
                    <div class="grid grid-cols-1 gap-3 rounded-lg border bg-gray-50 p-4 text-sm sm:grid-cols-2">
                        <div>
                            <span class="block text-xs text-gray-500"> Waktu </span>
                            <span class="font-medium text-gray-900">
                                {{ formatDateTime(selectedLog.created_at) }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-xs text-gray-500"> Verifikator </span>
                            <span class="font-medium text-gray-900">
                                {{ selectedLog.user?.name ?? 'Sistem' }}
                                <template v-if="selectedLog.user"> ({{ selectedLog.user.email }}) </template>
                            </span>
                        </div>

                        <div>
                            <span class="block text-xs text-gray-500"> Aksi </span>
                            <span class="font-medium text-gray-900">
                                {{ actionLabel(selectedLog.action) }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-xs text-gray-500"> Objek </span>
                            <span class="font-medium text-gray-900">
                                {{ auditableLabel(selectedLog) }}
                            </span>
                        </div>

                        <!-- <div>
                            <span class="block text-xs text-gray-500"> IP Address </span>
                            <span class="font-medium text-gray-900">
                                {{ selectedLog.ip_address ?? '-' }}
                            </span>
                        </div> -->

                        <div>
                            <span class="block text-xs text-gray-500"> User Agent </span>
                            <span class="break-words font-medium text-gray-900">
                                {{ selectedLog.user_agent ?? '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h3 class="mb-2 text-sm font-semibold text-gray-800">Perubahan Nilai</h3>

                        <div v-if="diffRows.length > 0" class="overflow-x-auto rounded-lg border">
                            <table class="w-full min-w-[500px] text-sm">
                                <thead class="border-b bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">Field</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">Sebelum</th>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700">Sesudah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    <tr v-for="row in diffRows" :key="row.field">
                                        <td class="px-4 py-2 font-medium text-gray-900">
                                            {{ row.field }}
                                        </td>
                                        <td class="whitespace-pre-wrap break-words px-4 py-2 text-red-700">
                                            {{ row.before }}
                                        </td>
                                        <td class="whitespace-pre-wrap break-words px-4 py-2 text-emerald-700">
                                            {{ row.after }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <p v-else class="text-sm text-gray-500">Tidak ada detail nilai sebelum/sesudah yang dicatat.</p>
                    </div>
                </template>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
