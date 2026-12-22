<script setup lang="ts">
import { Button } from '@/components/ui/button'
import Input from '@/components/ui/input/Input.vue'
import { Label } from '@/components/ui/label'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'
import { PinInput, PinInputGroup, PinInputSlot } from '@/components/ui/pin-input'

const page = usePage<{
    status?: string | null
}>()

const status = computed(() => page.props.status)

const emailForm = useForm({
    email: '',
})

const otpForm = useForm({
    otp: '',
})

function sendOtp() {
    emailForm.post(route('email-otp.send'), {
        preserveScroll: true,
    })
}

const otpValue = computed({
    get: () => otpForm.otp
        ? otpForm.otp.split('').map(Number)
        : [],
    set: (val: (number | undefined)[]) => {
        otpForm.otp = val
            .filter((digit): digit is number => digit !== undefined)
            .join('')
    },
})

function verifyOtp() {
    otpForm.post(route('email-otp.verify'), {
        preserveScroll: true,
        onError: () => {
            otpForm.reset('otp')
        },
    })
}
</script>

<template>

    <Head title="Verifikasi Email" />

    <div class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-10">
        <div class="w-full max-w-md space-y-6 rounded-xl border bg-white p-6 shadow-sm">
            <div class="space-y-2 text-center">
                <h1 class="text-2xl font-bold text-gray-900">
                    Verifikasi Email
                </h1>

                <p class="text-sm text-gray-600">
                    Masukkan email aktif untuk menerima kode OTP verifikasi akun SUMAS.
                </p>
            </div>

            <p v-if="status" class="rounded-md bg-green-50 p-3 text-sm text-green-700">
                {{ status }}
            </p>

            <form @submit.prevent="sendOtp" class="space-y-3">
                <Label for="email" class="block text-sm font-medium text-gray-700">
                    Email aktif
                </Label>

                <Input id="email" v-model="emailForm.email" type="email" required autocomplete="email"
                    placeholder="nama@email.com"
                    class="w-full focus-visible:ring-2 focus-visible:ring-yellow-400 focus-visible:ring-offset-0" />

                <p v-if="emailForm.errors.email" class="text-sm text-red-600">
                    {{ emailForm.errors.email }}
                </p>

                <Button type="submit" :disabled="emailForm.processing"
                    class="w-full rounded-md bg-yellow-400 px-4 py-2 font-semibold text-gray-900 hover:bg-yellow-500 disabled:opacity-60">
                    {{ emailForm.processing ? 'Mengirim...' : 'Kirim Kode OTP' }}
                </Button>
            </form>

            <div class="border-t pt-5">

                <form @submit.prevent="verifyOtp" class="space-y-4">
                    <Label class="block text-center text-sm font-medium text-gray-700">
                        Kode OTP
                    </Label>

                    <div class="flex justify-center">
                        <PinInput v-model="otpValue" type="number" placeholder="○" otp @complete="verifyOtp">
                            <PinInputGroup class="gap-2">
                                <PinInputSlot v-for="(id, index) in 6" :key="id" :index="index"
                                    class="h-12 w-11 rounded-md border text-lg font-semibold" />
                            </PinInputGroup>
                        </PinInput>
                    </div>

                    <p v-if="otpForm.errors.otp" class="text-center text-sm text-red-600">
                        {{ otpForm.errors.otp }}
                    </p>

                    <Button type="submit" :disabled="otpForm.processing || otpForm.otp.length < 6"
                        class="w-full rounded-md bg-green-600 px-4 py-2 font-semibold text-white hover:bg-green-700 disabled:opacity-60">
                        {{ otpForm.processing ? 'Memverifikasi...' : 'Verifikasi Email' }}
                    </Button>
                </form>
            </div>
        </div>
    </div>

</template>
