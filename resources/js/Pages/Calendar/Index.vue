<script setup>
import { ref } from "vue";
import { Head } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    Calendar as CalendarIcon,
    Clock,
    Target,
    Flame,
    ChevronLeft,
    ChevronRight,
} from "lucide-vue-next";

const props = defineProps({ sessions: Array, weeklyStats: Object });

const currentMonth = ref(new Date());
const today = new Date().toISOString().split("T")[0];
const todaySession = (props.sessions || []).find(
    (s) => s.session_date === today,
);
const selectedDate = ref({
    day: new Date().getDate(),
    date: today,
    pomodoros: todaySession?.completed_pomodoros || 0,
    minutes: todaySession?.focus_minutes || 0,
    isToday: true,
});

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

const getDaysInMonth = (date) => {
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const days = [];
    let startDay = firstDay.getDay() - 1;
    if (startDay < 0) startDay = 6;
    for (let i = 0; i < startDay; i++) days.push({ day: null });
    for (let d = 1; d <= lastDay.getDate(); d++) {
        const dateStr = `${year}-${String(month + 1).padStart(2, "0")}-${String(d).padStart(2, "0")}`;
        const session = (props.sessions || []).find(
            (s) => s.session_date === dateStr,
        );
        days.push({
            day: d,
            date: dateStr,
            pomodoros: session?.completed_pomodoros || 0,
            minutes: session?.focus_minutes || 0,
            isToday: dateStr === new Date().toISOString().split("T")[0],
        });
    }
    return days;
};

const prevMonth = () =>
    (currentMonth.value = new Date(
        currentMonth.value.getFullYear(),
        currentMonth.value.getMonth() - 1,
        1,
    ));
const nextMonth = () =>
    (currentMonth.value = new Date(
        currentMonth.value.getFullYear(),
        currentMonth.value.getMonth() + 1,
        1,
    ));
const getActivityLevel = (p) =>
    p === 0
        ? "bg-gray-100"
        : p < 2
          ? "bg-indigo-200"
          : p < 4
            ? "bg-indigo-400"
            : "bg-indigo-600";
const selectDay = (day) => {
    if (day.date) selectedDate.value = day;
};
</script>

<template>
    <Head title="Kalendarz" />
    <DashboardLayout>
        <div class="h-[calc(100vh-120px)] flex flex-col">
            <!-- Header with large stats -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1
                        class="text-2xl font-bold text-gray-900 dark:text-white"
                    >
                        Kalendarz aktywności
                    </h1>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Śledź swój postęp w nauce
                    </p>
                </div>
                <div class="flex gap-8">
                    <div class="text-right">
                        <p
                            class="text-4xl font-bold text-indigo-600 dark:text-indigo-400"
                        >
                            {{ weeklyStats?.total_pomodoros || 0 }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            sesji (7 dni)
                        </p>
                    </div>
                    <div class="text-right">
                        <p
                            class="text-4xl font-bold text-indigo-600 dark:text-indigo-400"
                        >
                            {{ weeklyStats?.total_focus || 0 }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            minut focus
                        </p>
                    </div>
                    <div class="text-right">
                        <p
                            class="text-4xl font-bold text-indigo-600 dark:text-indigo-400"
                        >
                            {{ weeklyStats?.streak || 0 }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            dni streak
                        </p>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <div class="flex-1 flex gap-4 min-h-0">
                <!-- Calendar -->
                <div
                    class="flex-1 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 flex flex-col"
                >
                    <div class="flex items-center justify-between mb-4">
                        <span
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                            >{{ monthNames[currentMonth.getMonth()] }}
                            {{ currentMonth.getFullYear() }}</span
                        >
                        <div class="flex gap-1">
                            <button
                                @click="prevMonth"
                                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400"
                            >
                                <ChevronLeft :size="20" />
                            </button>
                            <button
                                @click="nextMonth"
                                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-400"
                            >
                                <ChevronRight :size="20" />
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 gap-1 mb-2">
                        <div
                            v-for="d in dayNames"
                            :key="d"
                            class="text-center text-sm font-medium text-gray-400 dark:text-white py-2"
                        >
                            {{ d }}
                        </div>
                    </div>

                    <div class="flex-1 grid grid-cols-7 grid-rows-6 gap-1">
                        <div
                            v-for="(day, i) in getDaysInMonth(currentMonth)"
                            :key="i"
                            @click="day.day && selectDay(day)"
                            :class="[
                                'rounded-lg flex flex-col items-center justify-center cursor-pointer transition-all',
                                day.day
                                    ? 'hover:bg-indigo-50 dark:hover:bg-indigo-900/30'
                                    : '',
                                day.isToday
                                    ? 'ring-2 ring-indigo-500'
                                    : '',
                                selectedDate?.date === day.date
                                    ? 'bg-indigo-100 dark:bg-indigo-900/50'
                                    : '',
                            ]"
                        >
                            <span
                                v-if="day.day"
                                :class="[
                                    'text-sm',
                                    day.pomodoros > 0
                                        ? 'font-semibold text-gray-900 dark:text-white'
                                        : 'text-gray-400 dark:text-white',
                                ]"
                                >{{ day.day }}</span
                            >
                            <div
                                v-if="day.day && day.pomodoros > 0"
                                :class="[
                                    'w-2.5 h-2.5 rounded-full mt-1',
                                    getActivityLevel(day.pomodoros),
                                ]"
                            ></div>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-end gap-1.5 mt-3 text-xs text-gray-400 dark:text-gray-500"
                    >
                        <span>Mniej</span>
                        <div
                            class="w-3 h-3 rounded bg-gray-100 dark:bg-gray-700"
                        ></div>
                        <div class="w-3 h-3 rounded bg-indigo-200"></div>
                        <div class="w-3 h-3 rounded bg-indigo-400"></div>
                        <div class="w-3 h-3 rounded bg-indigo-600"></div>
                        <span>Więcej</span>
                    </div>
                </div>

                <!-- Selected day -->
                <div
                    class="w-64 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 flex flex-col"
                >
                    <p
                        class="text-base font-semibold text-gray-700 dark:text-gray-200 mb-4"
                    >
                        {{
                            selectedDate
                                ? `${selectedDate.day} ${monthNames[currentMonth.getMonth()]}`
                                : "Wybierz dzień"
                        }}
                    </p>

                    <div v-if="selectedDate" class="space-y-4 flex-1">
                        <div
                            class="p-5 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl text-center"
                        >
                            <p
                                class="text-4xl font-bold text-indigo-600 dark:text-indigo-400"
                            >
                                {{ selectedDate.pomodoros }}
                            </p>
                            <p
                                class="text-sm text-indigo-700 dark:text-indigo-300 mt-1"
                            >
                                sesji Pomodoro
                            </p>
                        </div>
                        <div
                            class="p-5 bg-indigo-50 dark:bg-indigo-900/30 rounded-xl text-center"
                        >
                            <p
                                class="text-4xl font-bold text-indigo-600 dark:text-indigo-400"
                            >
                                {{ selectedDate.minutes }}
                            </p>
                            <p
                                class="text-sm text-indigo-700 dark:text-indigo-300 mt-1"
                            >
                                minut focus
                            </p>
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex-1 flex items-center justify-center text-gray-300 dark:text-gray-600"
                    >
                        <div class="text-center">
                            <CalendarIcon
                                :size="40"
                                class="mx-auto mb-3 opacity-50"
                            />
                            <p class="text-sm">Kliknij dzień w kalendarzu</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>
