<script setup>
import { computed } from "vue";
import { Edit3, Trash2, Clock } from "lucide-vue-next";

const props = defineProps({
    flashcard: {
        type: Object,
        required: true,
    },
    showActions: {
        type: Boolean,
        default: true,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["click", "edit", "delete"]);

const getMasteryLevel = (rep) => {
    if (rep === 0) return { label: "Nowa", percent: 0, color: "gray" };
    if (rep < 3) return { label: "Początkująca", percent: 33, color: "blue" };
    if (rep < 5) return { label: "W trakcie", percent: 66, color: "yellow" };
    return { label: "Opanowana", percent: 100, color: "green" };
};

const mastery = computed(() =>
    getMasteryLevel(props.flashcard.repetitions || 0),
);

const masteryColorClass = computed(() => {
    const colors = {
        green: "bg-green-500",
        yellow: "bg-yellow-500",
        blue: "bg-blue-500",
        gray: "bg-gray-300",
    };
    return colors[mastery.value.color] || "bg-gray-300";
});

const masteryTextClass = computed(() => {
    const colors = {
        green: "text-green-600",
        yellow: "text-yellow-600",
        blue: "text-blue-600",
        gray: "text-gray-400",
    };
    return colors[mastery.value.color] || "text-gray-400";
});

const handleClick = () => {
    emit("click", props.flashcard);
};

const handleEdit = (e) => {
    e.stopPropagation();
    emit("edit", props.flashcard);
};

const handleDelete = (e) => {
    e.stopPropagation();
    emit("delete", props.flashcard);
};
</script>

<template>
    <div
        @click="handleClick"
        :class="[
            'group rounded-lg border border-gray-200 dark:border-gray-700 hover:border-purple-300 dark:hover:border-purple-600 transition-all bg-white dark:bg-gray-800 cursor-pointer hover:shadow-sm',
            compact ? 'p-2' : 'p-2.5',
        ]"
    >
        <!-- Header -->
        <div class="flex items-center justify-between mb-1.5 sm:mb-2">
            <span
                class="text-[10px] sm:text-xs px-1.5 sm:px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 truncate max-w-[100px] sm:max-w-[120px]"
            >
                {{ flashcard.category || "Brak kategorii" }}
            </span>
            <div class="flex items-center gap-1.5 sm:gap-2">
                <span
                    v-if="flashcard.is_due"
                    class="text-[10px] sm:text-xs font-medium text-orange-600 dark:text-orange-400 flex items-center gap-0.5 sm:gap-1"
                >
                    <Clock :size="10" class="sm:w-3 sm:h-3" />
                    <span class="hidden sm:inline">Do powtórki</span>
                </span>
                <span
                    :class="[
                        'text-[10px] sm:text-xs font-medium',
                        masteryTextClass,
                    ]"
                >
                    {{ mastery.label }}
                </span>
            </div>
        </div>

        <!-- Question -->
        <p
            :class="[
                'font-medium text-gray-900 dark:text-white line-clamp-2 mb-1.5 sm:mb-2 group-hover:text-purple-600 dark:group-hover:text-purple-400 transition-colors',
                compact ? 'text-xs' : 'text-xs sm:text-sm',
            ]"
        >
            {{ flashcard.question }}
        </p>

        <!-- Answer preview -->
        <p
            :class="[
                'text-gray-500 dark:text-gray-400 line-clamp-1',
                compact ? 'text-[10px]' : 'text-[10px] sm:text-xs',
            ]"
        >
            {{ flashcard.answer }}
        </p>

        <!-- Progress bar -->
        <div
            :class="[
                'bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden',
                compact ? 'mt-1.5 h-0.5' : 'mt-1.5 sm:mt-2 h-0.5 sm:h-1',
            ]"
        >
            <div
                :class="['h-full transition-all', masteryColorClass]"
                :style="{ width: mastery.percent + '%' }"
            />
        </div>

        <!-- Action buttons (always visible on mobile, hover on desktop) -->
        <div
            v-if="showActions"
            class="flex items-center gap-1 mt-1.5 sm:mt-2 sm:opacity-0 sm:group-hover:opacity-100 transition-opacity"
        >
            <button
                @click="handleEdit"
                class="p-1 sm:p-1.5 rounded-md hover:bg-purple-50 dark:hover:bg-purple-900/30 text-gray-400 hover:text-purple-600 dark:hover:text-purple-400 transition-colors"
                title="Edytuj"
            >
                <Edit3 :size="12" class="sm:w-3.5 sm:h-3.5" />
            </button>
            <button
                @click="handleDelete"
                class="p-1 sm:p-1.5 rounded-md hover:bg-red-50 dark:hover:bg-red-900/30 text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                title="Usuń"
            >
                <Trash2 :size="12" class="sm:w-3.5 sm:h-3.5" />
            </button>
        </div>
    </div>
</template>
