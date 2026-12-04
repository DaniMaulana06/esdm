<script setup lang="ts">
import type { CarouselApi } from '@/components/ui/carousel';
import { Carousel, CarouselContent, CarouselItem, CarouselNext, CarouselPrevious } from '@/components/ui/carousel';
import { ChevronLeft, ChevronRight, ImageOff, Instagram } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import type { BannerTinggi, WelcomeBanner } from './types';

const props = withDefaults(
    defineProps<{
        banners?: WelcomeBanner[];
        tinggi?: BannerTinggi;
        rasio?: string | null;
    }>(),
    {
        banners: () => [],
        tinggi: () => ({ hp: 224, tablet: 288, desktop: 352 }),
        rasio: null,
    },
);

const slides = computed<WelcomeBanner[]>(() => (props.banners ?? []).filter((banner) => banner.gambar));
const bisaGeser = computed(() => slides.value.length > 1);

const api = ref<CarouselApi>();
const aktif = ref(0);
const gagalMuat = ref<Record<number, boolean>>({});

// Tinggi frame diatur dari config/banner.php ('tinggi' / 'rasio'), bukan di file ini.
const pakaiRasio = computed(() => Boolean(props.rasio));

const gayaTinggi = computed<Record<string, string>>(() => {
    const gaya: Record<string, string> = {
        '--tinggi-banner-hp': `${props.tinggi?.hp ?? 224}px`,
        '--tinggi-banner-tablet': `${props.tinggi?.tablet ?? 288}px`,
        '--tinggi-banner-desktop': `${props.tinggi?.desktop ?? 352}px`,
    };

    if (props.rasio) {
        gaya['--rasio-banner'] = props.rasio;
    }

    return gaya;
});

// Embla (shadcn) mengirim instance lewat event init-api; dipakai untuk dot indikator.
const onInitApi = (instance: CarouselApi) => {
    if (!instance) return;

    api.value = instance;
    aktif.value = instance.selectedScrollSnap();

    instance.on('select', () => {
        aktif.value = instance.selectedScrollSnap();
    });
};

const keSlide = (index: number) => api.value?.scrollTo(index);

const posisiJudul = (banner: WelcomeBanner) =>
    banner.posisi === 'kanan-atas'
        ? 'right-0 top-0 max-w-[85%] items-end p-4 text-right sm:p-6'
        : 'bottom-0 left-0 max-w-[calc(100%_-_6.5rem)] items-start p-4 text-left sm:p-6';

const overlayJudul = (banner: WelcomeBanner) =>
    banner.posisi === 'kanan-atas'
        ? 'bg-gradient-to-bl from-black/85 via-black/45 to-transparent'
        : 'bg-gradient-to-t from-black/80 via-black/25 to-transparent';

// Gaya tombol panah: mengikuti Button shadcn, tapi tampil di atas foto.
const gayaPanah =
    'top-1/2 hidden h-9 w-9 -translate-y-1/2 border-0 bg-slate-950/45 text-white opacity-0 ring-1 ring-white/25 backdrop-blur-sm transition hover:bg-slate-950/70 hover:text-white focus-visible:opacity-100 disabled:opacity-0 group-hover:opacity-100 sm:inline-flex';
</script>

<template>
    <Carousel v-if="slides.length" :opts="{ align: 'start', containScroll: 'trimSnaps' }" :style="gayaTinggi"
        class="carousel-banner group w-full overflow-hidden bg-slate-900 shadow-sm focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:ring-inset focus-visible:outline-none"
        @init-api="onInitApi">

        <CarouselContent class="ml-0">
            <CarouselItem v-for="(banner, index) in slides" :key="`${banner.gambar}-${index}`" class="pl-0"
                :aria-label="`${index + 1} dari ${slides.length}`">
                <div class="banner-slide relative" :class="{ 'banner-slide--rasio': pakaiRasio }">
                    <img v-if="!gagalMuat[index]" :src="banner.gambar" :alt="banner.alt ?? banner.judul"
                        class="absolute inset-0 h-full w-full object-cover object-top"
                        :loading="index === 0 ? 'eager' : 'lazy'" decoding="async" @error="gagalMuat[index] = true" />

                    <div v-else
                        class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-slate-800 to-slate-950">
                        <ImageOff class="size-8 text-white/40" />
                    </div>

                    <div class="absolute inset-0" :class="overlayJudul(banner)"></div>

                    <div class="absolute flex flex-col gap-1 text-white [text-shadow:0_1px_4px_rgba(0,0,0,0.7)]"
                        :class="posisiJudul(banner)">
                        <p class="text-base leading-snug font-semibold drop-shadow sm:text-xl lg:text-2xl">
                            {{ banner.judul }}
                        </p>

                        <p v-if="banner.subjudul" class="text-xs text-white/80 sm:text-sm">
                            {{ banner.subjudul }}
                        </p>

                        <a v-if="banner.sumber && banner.sumberUrl" :href="banner.sumberUrl" target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2 inline-flex w-fit items-center gap-1 text-[10px] text-white/70 transition hover:text-white sm:text-xs">
                            <Instagram class="size-3" />
                            Sumber: {{ banner.sumber }}
                        </a>
                    </div>
                </div>
            </CarouselItem>
        </CarouselContent>

        <template v-if="bisaGeser">
            <CarouselPrevious :class="[gayaPanah, 'left-3 sm:left-5']">
                <ChevronLeft class="size-4" />
                <span class="sr-only">Banner sebelumnya</span>
            </CarouselPrevious>

            <CarouselNext :class="[gayaPanah, 'right-3 sm:right-5']">
                <ChevronRight class="size-4" />
                <span class="sr-only">Banner berikutnya</span>
            </CarouselNext>

            <!-- Dot indikator, sinkron lewat Embla API -->
            <div class="absolute right-3 bottom-3 flex sm:right-4 sm:bottom-4">
                <div class="flex items-center gap-1.5 rounded-full bg-black/40 px-2.5 py-1.5 backdrop-blur-sm">
                    <button v-for="(banner, index) in slides" :key="`dot-${index}`" type="button"
                        class="h-1.5 rounded-full transition-all focus-visible:ring-2 focus-visible:ring-amber-500 focus-visible:outline-none"
                        :class="index === aktif ? 'w-4 bg-white' : 'w-1.5 bg-white/50 hover:bg-white/80'"
                        :aria-label="`Tampilkan banner ${index + 1}`"
                        :aria-current="index === aktif ? 'true' : undefined" @click="keSlide(index)"></button>
                </div>
            </div>
        </template>
    </Carousel>
</template>

<style scoped>
/*
 * Tinggi frame banner per ukuran layar.
 * Nilainya dikirim dari config/banner.php -> 'tinggi' (hp / tablet / desktop).
 * Breakpoint mengikuti Tailwind: sm = 640px, lg = 1024px.
 */
.banner-slide {
    height: var(--tinggi-banner-hp, 14rem);
}

@media (min-width: 640px) {
    .banner-slide {
        height: var(--tinggi-banner-tablet, 18rem);
    }
}

@media (min-width: 1024px) {
    .banner-slide {
        height: var(--tinggi-banner-desktop, 22rem);
    }
}

/* Mode rasio: tinggi mengikuti lebar layar, foto tidak terpotong. */
.banner-slide.banner-slide--rasio {
    height: auto;
    aspect-ratio: var(--rasio-banner, 3 / 2);
}
</style>
