<script setup lang="ts">
import { Instagram } from 'lucide-vue-next';

withDefaults(defineProps<{ authenticated?: boolean }>(), {
    authenticated: false,
});
</script>

<template>
    <nav class="w-full bg-slate-950/20 px-4 py-3.5 shadow-sm backdrop-blur-sm sm:px-6">
        <div class="mx-auto flex max-w-8xl items-center justify-between gap-3">

            <!-- Logo -->
            <a href="https://desdm.sumselprov.go.id/" title="Kunjungi Website Dinas ESDM Sumsel" target="_blank" rel="noopener noreferrer">
                <div class="flex min-w-0 items-center gap-3">
                    <img src="/images/logo_esdm.png" alt="Logo ESDM" class="h-9 w-auto shrink-0 object-contain" />

                    <div class="min-w-0">
                        <h1 class="text-base font-bold tracking-tight text-white sm:text-xl">
                            Dinas ESDM
                            <span class="text-amber-400">Sumsel</span>
                        </h1>

                        <p class="text-[10px] text-white/75 sm:text-xs">
                            Portal Sumur Minyak Masyarakat Provinsi Sumsel
                        </p>
                    </div>
                </div>
            </a>

            <!-- Tombol navigasi -->
            <!-- <Link v-if="authenticated" :href="route('dashboard')"
                class="inline-flex shrink-0 items-center gap-2 rounded-full bg-amber-500 px-4 py-2 text-sm font-semibold text-white shadow-sm transition-all hover:bg-amber-600 sm:px-5">
                <Layers class="h-4 w-4" />
                Dashboard
            </Link>

            <Link v-else :href="route('login')"
                class="shrink-0 rounded-full bg-amber-500 px-5 py-2 text-sm font-semibold text-white shadow-sm transition-all hover:bg-amber-600">
                Login
            </Link> -->

            <!-- Instagram -->
            <a href="https://www.instagram.com/desdm.sumselprov/" target="_blank" rel="noopener noreferrer"
                aria-label="Instagram Dinas ESDM Sumsel" title="Kunjungi Instagram Dinas ESDM Sumsel"
                class="group inline-flex shrink-0 items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-2 text-white shadow-sm backdrop-blur-md transition-all duration-300 hover:border-amber-400 hover:bg-white/20 hover:shadow-lg sm:px-4">
                <Instagram
                    class="size-5 text-white transition-all duration-300 group-hover:scale-110 group-hover:text-amber-400" />

                <span class="hidden text-xs font-semibold text-white sm:inline group-hover:text-amber-400">
                    Instagram
                </span>
            </a>
        </div>
    </nav>
</template>
