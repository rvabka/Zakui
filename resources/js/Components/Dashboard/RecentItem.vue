<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { FileText, Image, FileType, File, CheckCircle2 } from 'lucide-vue-next';

const props = defineProps({
    id: Number,
    title: String,
    date: [String, Date],
    type: String,
    href: String,
    hasSummary: Boolean,
});

const icon = computed(() => {
    switch (props.type) {
        case 'PDF':
            return FileText;
        case 'Zdjęcie':
            return Image;
        case 'Word':
            return FileType;
        default:
            return File;
    }
});

const typeColor = computed(() => {
    switch (props.type) {
        case 'PDF':
            return 'bg-red-50 text-red-700 border-red-200';
        case 'Zdjęcie':
            return 'bg-blue-50 text-blue-700 border-blue-200';
        case 'Word':
            return 'bg-indigo-50 text-indigo-700 border-indigo-200';
        default:
            return 'bg-gray-50 text-gray-700 border-gray-200';
    }
});

const formattedDate = computed(() => {
    const d = new Date(props.date);
    const now = new Date();
    const diffTime = Math.abs(now - d);
    const diffDays = Math.floor(diffTime / (1000 * 60 * 60 * 24));

    if (diffDays === 0) {
        return 'Dzisiaj';
    } else if (diffDays === 1) {
        return 'Wczoraj';
    } else if (diffDays < 7) {
        return `${diffDays} dni temu`;
    } else {
        return d.toLocaleDateString('pl-PL', {
            day: 'numeric',
            month: 'short',
        });
    }
});
</script>

<template>
    <Link
        :href="href"
        class="group flex items-center gap-4 rounded-2xl border-2 border-gray-200 bg-white p-4 transition-all hover:border-indigo-300 hover:shadow-md"
    >
        <!-- Icon -->
        <div :class="[
            'flex h-12 w-12 items-center justify-center rounded-xl border-2 transition-colors',
            typeColor
        ]">
            <component :is="icon" :size="20" />
        </div>

        <!-- Content -->
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-1">
                <h3 class="text-sm font-semibold text-gray-900 truncate group-hover:text-indigo-600 transition-colors">
                    {{ title }}
                </h3>
                <CheckCircle2
                    v-if="hasSummary"
                    :size="16"
                    class="flex-shrink-0 text-green-600"
                    title="Ma streszczenie"
                />
            </div>
            <div class="flex items-center gap-3 text-xs text-gray-500">
                <span>{{ type }}</span>
                <span>•</span>
                <span>{{ formattedDate }}</span>
            </div>
        </div>

        <!-- Arrow -->
        <svg
            class="h-5 w-5 flex-shrink-0 text-gray-400 transition-transform group-hover:translate-x-1 group-hover:text-indigo-600"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M9 5l7 7-7 7"
            />
        </svg>
    </Link>
</template>