<script setup>
import { computed, onMounted, onUnmounted } from "vue";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import DragOverlay from "@/Components/DragOverlay.vue";
import { Head, Link } from "@inertiajs/vue3";
import { useFileUpload } from "@/Composables/useFileUpload";
import { Upload, Clock, Flame, ArrowUpRight, Zap } from "lucide-vue-next";
import MiniCalendar from "@/Components/MiniCalendar.vue";
import UploadCard from "@/Components/UploadCard.vue";

const props = defineProps({
    stats: Object,
    recentUploads: Array,
    greeting: String,
    timeContext: String,
});

const {
    isDragging,
    handlePaste,
    handleDragOver,
    handleDragLeave,
    handleDrop,
    handleFileInput,
    cleanup,
} = useFileUpload({ redirectAfterSelect: true });

onMounted(() => {
    document.addEventListener("paste", handlePaste);
    document.addEventListener("dragover", handleDragOver);
    document.addEventListener("dragleave", handleDragLeave);
    document.addEventListener("drop", handleDrop);
});

onUnmounted(() => {
    document.removeEventListener("paste", handlePaste);
    document.removeEventListener("dragover", handleDragOver);
    document.removeEventListener("dragleave", handleDragLeave);
    document.removeEventListener("drop", handleDrop);
    cleanup();
});

const contextualMessage = computed(() => {
    const hour = new Date().getHours();
    if (hour >= 22 || hour < 6) return "Zakuwamy przed snem?";
    if (hour >= 6 && hour < 12) return "Świetny czas na naukę";
    if (hour >= 12 && hour < 18) return "Kontynuujmy naukę";
    return "Wieczorna sesja?";
});

const motivationalQuote = computed(() => {
    const quotes = [
        "Jesteś nie do zatrzymania!",
        "Konsekwencja to klucz!",
        "Każdy dzień się liczy!",
        "Robisz postępy!",
        "Świetna robota!",
    ];
    const streak = props.stats?.streak || 0;
    return streak === 0
        ? "Pora zacząć działać!"
        : quotes[streak % quotes.length];
});

const todayProgress = computed(() => {
    const total = props.stats?.flashcards?.due_today || 0;
    const reviewed = props.stats?.flashcards?.reviewed_today || 0;
    if (total === 0) return 0;
    return Math.round((reviewed / total) * 100);
});

const remainingToday = computed(() => {
    const total = props.stats?.flashcards?.due_today || 0;
    const reviewed = props.stats?.flashcards?.reviewed_today || 0;
    return Math.max(0, total - reviewed);
});

const circumference = 2 * Math.PI * 40;
const dashOffset = computed(() => {
    return circumference - (todayProgress.value / 100) * circumference;
});
</script>

<template>
    <Head title="Pulpit" />

    <DashboardLayout>
        <DragOverlay v-if="isDragging" />

        <div class="max-w-full mx-auto flex flex-col h-full">
            <!-- Header -->
            <div class="mb-6">
                <p
                    class="text-base font-light text-gray-500 dark:text-gray-400 mb-1"
                >
                    {{ greeting }}
                </p>
                <h1
                    class="text-3xl font-semibold text-gray-900 dark:text-white"
                >
                    {{ contextualMessage }}
                </h1>
            </div>

            <!-- 🔥 NOWY LAYOUT: Stats po lewej, Materiały po prawej -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 flex-1">
                <!-- LEWA KOLUMNA: Stats (1/3 szerokości) -->
                <div class="lg:col-span-1 flex flex-col gap-4">
                    <!-- Streak Card -->
                    <Link
                        href="#"
                        class="group block relative overflow-hidden rounded-2xl p-6 border-2 border-gray-200 dark:border-gray-700 bg-gradient-to-br from-orange-50 via-red-50 to-pink-50 dark:from-orange-900/20 dark:via-red-900/20 dark:to-pink-900/20 hover:border-orange-300 dark:hover:border-orange-600 transition-all flex-1"
                    >
                        <div class="absolute inset-0 opacity-10">
                            <div
                                class="absolute top-0 right-0 w-24 h-24 bg-orange-400 rounded-full blur-3xl animate-pulse"
                            ></div>
                            <div
                                class="absolute bottom-0 left-0 w-28 h-28 bg-red-400 rounded-full blur-3xl animate-pulse delay-700"
                            ></div>
                        </div>
                        <div class="relative">
                            <div class="mb-3">
                                <span
                                    class="text-xs uppercase tracking-wider text-orange-700 dark:text-orange-400 font-medium"
                                >
                                    Twój streak
                                </span>
                            </div>
                            <div class="text-center py-4">
                                <!-- 🔥 Animated Flame -->
                                <div
                                    class="flame-container mx-auto mb-3 relative w-16 h-16"
                                >
                                    <Flame
                                        :size="64"
                                        class="flame-icon absolute inset-0 text-orange-500"
                                    />
                                    <Flame
                                        :size="64"
                                        class="flame-glow absolute inset-0 text-orange-400 opacity-50"
                                    />
                                </div>
                                <p
                                    class="text-5xl text-gray-900 dark:text-white tabular-nums mb-1 font-bold"
                                >
                                    {{ props.stats?.streak || 0 }}
                                </p>
                                <p
                                    class="text-sm text-gray-700 dark:text-gray-300 font-medium mb-2"
                                >
                                    Dni z rzędu
                                </p>
                                <p
                                    class="text-xs text-orange-700 dark:text-orange-400 font-medium"
                                >
                                    {{ motivationalQuote }}
                                </p>
                            </div>
                        </div>
                    </Link>

                    <!-- Today's Goal Card -->
                    <Link
                        :href="remainingToday > 0 ? '/flashcards/review' : '#'"
                        class="group block relative overflow-hidden rounded-2xl p-6 border-2 transition-all border-indigo-600 bg-indigo-600 hover:bg-indigo-700 dark:text-white"
                    >
                        <div class="mb-3">
                            <span
                                class="text-xs uppercase tracking-wider font-medium text-white"
                            >
                                Cel na dziś
                            </span>
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="relative flex-shrink-0">
                                <svg class="w-20 h-20 transform -rotate-90">
                                    <circle
                                        cx="40"
                                        cy="40"
                                        r="32"
                                        class="fill-none stroke-indigo-500"
                                        stroke-width="6"
                                    />
                                    <circle
                                        v-if="todayProgress > 0"
                                        cx="40"
                                        cy="40"
                                        r="32"
                                        class="fill-none stroke-white transition-all duration-300"
                                        stroke-width="6"
                                        :stroke-dasharray="circumference * 0.8"
                                        :stroke-dashoffset="
                                            circumference * 0.8 -
                                            (todayProgress / 100) *
                                                circumference *
                                                0.8
                                        "
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <div
                                    class="absolute inset-0 flex items-center justify-center"
                                >
                                    <span
                                        class="text-xl font-medium tabular-nums text-white"
                                    >
                                        {{ remainingToday }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex-1">
                                <p
                                    v-if="remainingToday > 0"
                                    class="text-sm font-medium mb-1 text-white"
                                >
                                    Fiszki czekają!
                                </p>
                                <p
                                    v-else
                                    class="text-sm font-medium mb-1 text-white"
                                >
                                    Wszystko zrobione! 🎉
                                </p>
                                <p
                                    v-if="
                                        props.stats?.flashcards?.due_today > 0
                                    "
                                    class="text-sm mb-2 text-indigo-200"
                                >
                                    {{
                                        props.stats.flashcards.reviewed_today
                                    }}/{{ props.stats.flashcards.due_today }}
                                </p>
                                <div
                                    v-if="remainingToday > 0"
                                    class="inline-flex items-center gap-1 text-sm font-medium text-white"
                                >
                                    <Zap :size="12" />
                                    <span>Lecimy!</span>
                                    <ArrowUpRight :size="12" />
                                </div>
                            </div>
                        </div>
                    </Link>
                </div>

                <!-- PRAWA KOLUMNA: Ostatnie materiały (2/3 szerokości) -->
                <div class="lg:col-span-2 flex flex-col gap-6">
                    <!-- Upload Zone + Mini Calendar side by side -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Upload Zone -->
                        <label class="group block cursor-pointer">
                            <input
                                type="file"
                                class="hidden"
                                accept="image/jpeg,image/jpg,image/png,image/webp,application/pdf"
                                @change="handleFileInput"
                            />
                            <div
                                class="h-full border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-xl p-6 text-center transition-all group-hover:border-indigo-400 dark:group-hover:border-indigo-500 group-hover:bg-indigo-50/30 dark:group-hover:bg-indigo-900/20 flex flex-col items-center justify-center"
                            >
                                <Upload
                                    :size="28"
                                    class="mx-auto mb-2 text-indigo-500 dark:text-indigo-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition-colors"
                                    stroke-width="1.5"
                                />
                                <p
                                    class="text-sm text-gray-900 dark:text-white font-medium mb-1"
                                >
                                    Przeciągnij lub kliknij
                                </p>
                                <p
                                    class="text-xs font-medium text-indigo-500 dark:text-indigo-400"
                                >
                                    PDF, PNG, JPG · max 100MB
                                </p>
                            </div>
                        </label>

                        <!-- Mini Calendar -->
                        <div
                            class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 overflow-hidden"
                        >
                            <MiniCalendar
                                :sessions="$page.props.studySessions || []"
                            />
                        </div>
                    </div>

                    <!-- Ostatnie materiały - główna sekcja -->
                    <div
                        v-if="recentUploads && recentUploads.length > 0"
                        class="flex flex-col flex-1"
                    >
                        <div class="flex items-center justify-between mb-4">
                            <h2
                                class="text-2xl font-light text-gray-900 dark:text-white"
                            >
                                Ostatnie materiały
                            </h2>
                            <Link
                                href="/uploads"
                                class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 transition-colors flex items-center gap-1"
                            >
                                Zobacz wszystkie
                                <ArrowUpRight :size="16" />
                            </Link>
                        </div>

                        <div
                            class="grid grid-cols-1 md:grid-cols-2 gap-4 flex-1"
                        >
                            <UploadCard
                                v-for="upload in recentUploads.slice(0, 2)"
                                :key="upload.id"
                                :upload="upload"
                                variant="dashboard"
                            />
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div
                        v-else
                        class="text-center py-12 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800/50"
                    >
                        <div
                            class="w-14 h-14 mx-auto mb-3 rounded-full bg-white dark:bg-gray-700 flex items-center justify-center shadow-sm"
                        >
                            <Clock
                                :size="24"
                                class="text-gray-400 dark:text-gray-500"
                            />
                        </div>
                        <h3
                            class="text-lg font-semibold text-gray-900 dark:text-white mb-1"
                        >
                            Brak materiałów
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Dodaj pierwszy materiał, aby zobaczyć go tutaj
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>

<style scoped>
/* 🔥 Flame Animation */
.flame-container {
    filter: drop-shadow(0 0 8px rgba(251, 146, 60, 0.6));
}

.flame-icon {
    animation:
        flame-flicker 0.8s ease-in-out infinite alternate,
        flame-dance 1.5s ease-in-out infinite;
}

.flame-glow {
    animation:
        flame-glow 0.6s ease-in-out infinite alternate,
        flame-dance 1.2s ease-in-out infinite reverse;
}

@keyframes flame-flicker {
    0% {
        opacity: 1;
        transform: scale(1) rotate(-1deg);
        filter: brightness(1);
    }
    50% {
        opacity: 0.9;
        filter: brightness(1.1);
    }
    100% {
        opacity: 1;
        transform: scale(1.05) rotate(1deg);
        filter: brightness(1.2);
    }
}

@keyframes flame-dance {
    0%,
    100% {
        transform: translateY(0) scaleY(1);
    }
    25% {
        transform: translateY(-2px) scaleY(1.02);
    }
    50% {
        transform: translateY(-1px) scaleY(0.98);
    }
    75% {
        transform: translateY(-3px) scaleY(1.03);
    }
}

@keyframes flame-glow {
    0% {
        opacity: 0.3;
        transform: scale(1.05);
    }
    100% {
        opacity: 0.6;
        transform: scale(1.12);
    }
}
</style>
