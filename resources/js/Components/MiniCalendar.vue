<script setup>
import { ref, computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { ChevronLeft, ChevronRight } from "lucide-vue-next";

const props = defineProps({
    sessions: { type: Array, default: () => [] },
});

const currentMonth = ref(new Date());

const monthNames = [
    "Styczeń",
    "Luty",
    "Marzec",
    "Kwiecień",
    "Maj",
    "Czerwiec",
    "Lipiec",
    "Sierpień",
    "Wrzesień",
    "Październik",
    "Listopad",
    "Grudzień",
];
const dayNames = ["Pn", "Wt", "Śr", "Cz", "Pt", "So", "Nd"];

const getDaysInMonth = computed(() => {
    const date = currentMonth.value;
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const days = [];

    let startDay = firstDay.getDay() - 1;
    if (startDay < 0) startDay = 6;

    for (let i = 0; i < startDay; i++) {
        days.push({ day: null });
    }

    const today = new Date().toISOString().split("T")[0];

    for (let d = 1; d <= lastDay.getDate(); d++) {
        const dateStr = `${year}-${String(month + 1).padStart(2, "0")}-${String(d).padStart(2, "0")}`;
        const session = (props.sessions || []).find(
            (s) => s.session_date === dateStr,
        );
        days.push({
            day: d,
            date: dateStr,
            pomodoros: session?.completed_pomodoros || 0,
            isToday: dateStr === today,
        });
    }

    return days;
});

const prevMonth = () => {
    currentMonth.value = new Date(
        currentMonth.value.getFullYear(),
        currentMonth.value.getMonth() - 1,
        1,
    );
};

const nextMonth = () => {
    currentMonth.value = new Date(
        currentMonth.value.getFullYear(),
        currentMonth.value.getMonth() + 1,
        1,
    );
};

const getActivityLevel = (p) => {
    if (p === 0) return "bg-gray-100";
    if (p < 2) return "bg-indigo-200";
    if (p < 4) return "bg-indigo-400";
    return "bg-indigo-600";
};
</script>

<template>
    <div class="border-t border-gray-200 dark:border-gray-700 p-4">
        <!-- Header -->
        <div class="flex items-center justify-between mb-3">
            <span class="text-sm font-semibold text-gray-900 dark:text-white">
                {{ monthNames[currentMonth.getMonth()] }}
                {{ currentMonth.getFullYear() }}
            </span>
            <div class="flex gap-1">
                <button
                    @click="prevMonth"
                    class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400"
                >
                    <ChevronLeft :size="16" />
                </button>
                <button
                    @click="nextMonth"
                    class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400"
                >
                    <ChevronRight :size="16" />
                </button>
            </div>
        </div>

        <!-- Day names -->
        <div class="grid grid-cols-7 gap-1 mb-1">
            <div
                v-for="day in dayNames"
                :key="day"
                class="text-center text-xs font-medium text-gray-400 dark:text-gray-500 py-1"
            >
                {{ day }}
            </div>
        </div>

        <!-- Calendar grid -->
        <div class="grid grid-cols-7 gap-1">
            <div
                v-for="(day, i) in getDaysInMonth"
                :key="i"
                :class="[
                    'rounded-lg flex flex-col items-center justify-center py-1.5',
                    day.day
                        ? 'hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer'
                        : '',
                    day.isToday ? 'ring-2 ring-indigo-500' : '',
                ]"
            >
                <span
                    v-if="day.day"
                    :class="[
                        'text-xs',
                        day.pomodoros > 0
                            ? 'font-semibold text-gray-900 dark:text-white'
                            : 'text-gray-400 dark:text-gray-500',
                    ]"
                >
                    {{ day.day }}
                </span>
                <div
                    v-if="day.day && day.pomodoros > 0"
                    :class="[
                        'w-2.5 h-2.5 rounded-full mt-0.5',
                        getActivityLevel(day.pomodoros),
                    ]"
                ></div>
            </div>
        </div>

        <!-- Legend -->
        <div
            class="flex items-center justify-end gap-1 mt-2 text-xs text-gray-400 dark:text-gray-500"
        >
            <span>Mniej</span>
            <div class="w-2 h-2 rounded bg-gray-100 dark:bg-gray-700"></div>
            <div class="w-2 h-2 rounded bg-indigo-200"></div>
            <div class="w-2 h-2 rounded bg-indigo-400"></div>
            <div class="w-2 h-2 rounded bg-indigo-600"></div>
            <span>Więcej</span>
        </div>

        <!-- Link to full calendar -->
        <Link
            href="/calendar"
            class="mt-3 block text-center text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-medium"
        >
            Zobacz pełny kalendarz →
        </Link>
    </div>
</template>
