<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { formatRelativeTime } from '@/lib/formatters';
import type { AppNotification, SharedData } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, Inbox } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

const page = usePage<SharedData>();

const open = ref(false);
const notifications = ref<AppNotification[]>([]);
const unreadCount = ref(0);
const loading = ref(false);

const syncFromPage = () => {
    notifications.value = page.props.notifications ?? [];
    unreadCount.value = page.props.unreadNotificationsCount ?? 0;
};

syncFromPage();

watch(() => page.props.notifications, syncFromPage, { deep: true });
watch(
    () => page.props.unreadNotificationsCount,
    (value) => {
        unreadCount.value = value ?? 0;
    },
);

const refresh = async () => {
    if (loading.value) {
        return;
    }

    loading.value = true;

    try {
        const response = await fetch(route('notifications.index'), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();
        notifications.value = data.notifications ?? [];
        unreadCount.value = data.unread_count ?? 0;
    } catch {
        // Biarkan data terakhir tetap tampil jika polling gagal.
    } finally {
        loading.value = false;
    }
};

watch(open, (value) => {
    if (value) {
        refresh();
    }
});

let interval: number | undefined;

onMounted(() => {
    interval = window.setInterval(refresh, 60_000);
});

onUnmounted(() => {
    if (interval) {
        window.clearInterval(interval);
    }
});

const openNotification = (item: AppNotification) => {
    router.post(route('notifications.read', { notification: item.id }));
};

const markAllAsRead = () => {
    router.post(route('notifications.read-all'), {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            unreadCount.value = 0;
            notifications.value = notifications.value.map((item) => ({
                ...item,
                read_at: item.read_at ?? new Date().toISOString(),
            }));
        },
    });
};

const badgeLabel = computed(() => (unreadCount.value > 9 ? '9+' : String(unreadCount.value)));
</script>

<template>
    <Popover v-model:open="open">
        <PopoverTrigger as-child>
            <Button variant="ghost" size="icon" class="relative h-10 w-10 shrink-0" aria-label="Notifikasi">
                <Bell class="size-4" :stroke-width="3" />

                <span v-if="unreadCount > 0"
                    class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-semibold leading-none text-white">
                    {{ badgeLabel }}
                </span>
            </Button>
        </PopoverTrigger>

        <PopoverContent align="end" class="w-[min(22rem,calc(100vw_-_2rem))] p-0">
            <div class="flex items-center justify-between gap-2 border-b px-4 py-3">
                <div class="flex min-w-0 items-center gap-2">
                    <Bell class="size-6 me-1 shrink-0 text-muted-foreground" />
                    <div>
                        <p class="text-sm font-semibold">Notifikasi</p>
                        <p class="text-xs text-muted-foreground">
                            {{ unreadCount }} belum dibaca
                        </p>
                    </div>
                </div>

                <button v-if="unreadCount > 0" type="button"
                    class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    @click="markAllAsRead">
                    <CheckCheck class="size-3.5" />
                    Tandai semua
                </button>
            </div>

            <div v-if="notifications.length === 0" class="flex flex-col items-center gap-2 px-4 py-10 text-center">
                <Inbox class="size-8 text-muted-foreground" />
                <p class="text-sm text-muted-foreground">Belum ada notifikasi</p>
            </div>

            <div v-else class="max-h-[420px] overflow-y-auto overscroll-contain">
                <button v-for="item in notifications" :key="item.id" type="button"
                    class="flex w-full gap-3 border-b px-4 py-3 text-left transition-colors last:border-b-0 hover:bg-accent"
                    :class="!item.read_at ? 'bg-primary/5' : ''" @click="openNotification(item)">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full"
                        :class="!item.read_at ? 'bg-primary' : 'bg-transparent'" />

                    <span class="min-w-0 flex-1">
                        <span class="flex items-start justify-between gap-2">
                            <span class="text-sm" :class="!item.read_at ? 'font-semibold' : 'font-medium'">
                                {{ item.title }}
                            </span>

                            <span class="shrink-0 text-[11px] text-muted-foreground">
                                {{ formatRelativeTime(item.created_at) }}
                            </span>
                        </span>

                        <span class="mt-0.5 block text-xs leading-relaxed text-muted-foreground">
                            {{ item.message }}
                        </span>

                        <span v-if="item.catatan_dinas"
                            class="mt-1.5 block rounded-md bg-muted px-2 py-1 text-xs italic text-foreground">
                            Catatan dinas: {{ item.catatan_dinas }}
                        </span>
                    </span>
                </button>
            </div>
        </PopoverContent>
    </Popover>
</template>
