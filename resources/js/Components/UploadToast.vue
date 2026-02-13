<script setup>
defineProps({
    progress: {
        type: Number,
        required: true,
    },
});
</script>

<template>
    <div
        class="fixed bottom-6 right-6 z-50 w-72 bg-white border border-gray-200 rounded-xl p-4 shadow-sm"
    >
        <div class="mb-2 flex justify-between text-sm">
            <span class="text-indigo-500 font-medium">Przesyłanie</span>
            <span class="font-medium text-gray-900">{{ progress }}%</span>
        </div>
        <div class="h-1 bg-gray-100 rounded-full overflow-hidden">
            <div
                class="h-full bg-indigo-600 transition-all"
                :style="{ width: `${progress}%` }"
            />
        </div>
    </div>
</template>
