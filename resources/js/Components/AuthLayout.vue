<script setup>
import DottedBackground from "@/Components/DottedBackground.vue";
import { Head, Link } from "@inertiajs/vue3";

defineProps({
    title: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <Head :title="title" />
    <div class="bg-white dark:bg-gray-900 min-h-screen flex flex-col">
        <div class="p-6 flex flex-col flex-1">
            <div
                class="relative flex-1 flex items-center justify-center rounded-2xl overflow-hidden border-2 border-[#DDDFDE] dark:border-gray-700"
            >
                <DottedBackground />

                <div class="relative z-10 w-full py-12 px-4">
                    <div class="max-w-md mx-auto">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
