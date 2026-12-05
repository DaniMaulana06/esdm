<script setup lang="ts">
import { PieChart as PieChartIcon } from 'lucide-vue-next';

interface CategorySegment {
    name: string;
    count: number;
    percentage: number;
    color: string;
    bgClass: string;
    textClass: string;
    badge: string;
    strokeDash: string;
    strokeOffset: number;
}

defineProps<{
    categoryStats: CategorySegment[];
    hoveredCategory: string | null;
    activeHoveredData: CategorySegment | null;
    selectedKabupaten: string | null;
    totalBku: number;
}>();

const emit = defineEmits<{ (e: 'update:hoveredCategory', value: string | null): void }>();

const formatPercent = (value: number) => value.toLocaleString('id-ID', { maximumFractionDigits: 1 });
</script>

<template>
    <section class="dark:border-slate-800 dark:bg-slate-900 rounded-2xl border border-slate-200/80 bg-white shadow-sm">
        <div
            class="dark:border-slate-800 dark:bg-slate-900/50 flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-5 py-3">
            <h3 class="dark:text-slate-200 flex items-center gap-2 text-sm font-semibold text-slate-800">
                <PieChartIcon class="h-4 w-4 text-blue-500" />Proporsi Kategori BKU
            </h3>
            <span v-if="selectedKabupaten"
                class="dark:bg-amber-950/80 dark:text-amber-300 rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                {{ selectedKabupaten }}
            </span>
            <span v-else class="text-[11px] text-slate-500">Semua Wilayah</span>
        </div>

        <div class="p-5">
            <div v-if="categoryStats.length > 0" class="flex flex-col items-center gap-5 sm:flex-row sm:items-center">
                <!-- Donut chart (kiri) -->
                <div class="relative h-36 w-36 flex-shrink-0 sm:h-40 sm:w-40">
                    <svg viewBox="0 0 42 42" class="h-full w-full">
                        <circle cx="21" cy="21" r="15.91549430918954" fill="transparent" stroke="currentColor"
                            stroke-width="5" class="dark:text-slate-800 text-slate-100" />
                        <circle v-for="slice in categoryStats" :key="slice.name" cx="21" cy="21" r="15.91549430918954"
                            fill="transparent" :stroke="slice.color"
                            :stroke-width="hoveredCategory === slice.name ? '6.5' : '5'"
                            :stroke-dasharray="slice.strokeDash" :stroke-dashoffset="slice.strokeOffset"
                            transform="rotate(-90 21 21)" class="cursor-pointer transition-all duration-300"
                            :class="{ 'opacity-40': hoveredCategory && hoveredCategory !== slice.name }"
                            @mouseenter="emit('update:hoveredCategory', slice.name)"
                            @mouseleave="emit('update:hoveredCategory', null)" />
                    </svg>

                    <div
                        class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <template v-if="activeHoveredData">
                            <span class="dark:text-white text-2xl font-bold tracking-tight text-slate-800">{{
                                formatPercent(activeHoveredData.percentage)
                                }}%</span>
                            <span
                                class="dark:text-slate-400 max-w-[90px] truncate text-[10px] font-semibold text-slate-500">{{
                                    activeHoveredData.name
                                }}</span>
                        </template>
                        <template v-else>
                            <span class="dark:text-white text-2xl font-bold tracking-tight text-slate-800">{{ totalBku
                                }}</span>
                            <span class="text-[10px] font-medium tracking-wider text-slate-400 uppercase">Total
                                BKU</span>
                        </template>
                    </div>
                </div>

                <!-- Legenda vertikal (kanan) -->
                <div class="min-w-0 w-full flex-1 space-y-1.5">
                    <div v-for="cat in categoryStats" :key="cat.name"
                        @mouseenter="emit('update:hoveredCategory', cat.name)"
                        @mouseleave="emit('update:hoveredCategory', null)"
                        class="flex cursor-pointer items-center justify-between gap-2 rounded-lg border px-2.5 py-1.5 transition-all"
                        :class="hoveredCategory === cat.name
                                ? 'dark:border-slate-700 dark:bg-slate-800 border-slate-300 bg-slate-50 shadow-sm'
                                : 'dark:border-slate-800/80 dark:bg-slate-900/40 dark:hover:bg-slate-800/60 border-slate-100 bg-slate-50/50 hover:bg-slate-50'
                            ">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="h-2.5 w-2.5 flex-shrink-0 rounded-full"
                                :style="{ backgroundColor: cat.color }" />
                            <span class="dark:text-slate-300 truncate text-xs font-semibold text-slate-700"
                                :title="cat.name">{{
                                cat.name }}</span>
                        </div>

                        <div class="flex flex-shrink-0 items-center gap-1.5 text-xs">
                            <span class="dark:text-white font-bold text-slate-900">{{ cat.count }}</span>
                            <span
                                class="dark:bg-slate-800 dark:text-slate-300 rounded bg-slate-200/70 px-1 py-0.5 text-[10px] font-bold text-slate-700">
                                {{ formatPercent(cat.percentage) }}%
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="py-6 text-center text-sm text-slate-500">Belum ada data kategori untuk wilayah ini.</div>
        </div>
    </section>
</template>
