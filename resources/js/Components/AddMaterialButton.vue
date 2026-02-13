<script setup>
import { Link } from "@inertiajs/vue3";
import { Plus } from "lucide-vue-next";

defineProps({
    variant: {
        type: String,
        default: "default",
    },
});
</script>

<template>
    <Link
        v-if="variant === 'sidebar'"
        href="/uploads/create"
        class="flex items-center justify-center gap-3 w-full px-4 py-3 bg-indigo-600 text-white dark:text-white dark:hover:text-white rounded-xl hover:bg-indigo-700 transition-colors font-medium text-sm"
    >
        <Plus :size="20" />
        <span>Dodaj materiał</span>
    </Link>

    <Link
        v-else
        href="/uploads/create"
        class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white dark:text-white dark:hover:text-white  hover:bg-indigo-700 transition-colors"
    >
        <Plus :size="18" class="mr-2" />
        Dodaj materiał
    </Link>
</template>
