<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { router } from "@inertiajs/vue3";
import {
    RotateCcw,
    X,
    Check,
    Brain,
    Trophy,
    ArrowLeft,
    Minus,
    Calendar,
    BookOpen,
} from "lucide-vue-next";

const props = defineProps({
    flashcards: Array,
    initialStats: {
        type: Object,
        default: () => ({ again: 0, hard: 0, good: 0 }),
    },
    onExit: Function, // Callback to go back/exit
});

const currentIndex = ref(0);
const isFlipped = ref(false);
const isAnimating = ref(false);
const answeredCount = ref(0);
const sessionStats = ref({ ...props.initialStats });

const currentFlashcard = computed(
    () => props.flashcards[currentIndex.value] || null,
);
const hasNext = computed(
    () => currentIndex.value < props.flashcards.length - 1,
);
const progress = computed(() =>
    props.flashcards.length > 0
        ? ((answeredCount.value / props.flashcards.length) * 100).toFixed(0)
        : 0,
);
const isCompleted = computed(
    () =>
        props.flashcards.length > 0 &&
        answeredCount.value === props.flashcards.length,
);

// Nowy stan: brak fiszek do nauki na starcie
const isEmpty = computed(
    () => !props.flashcards || props.flashcards.length === 0,
);

const getNextInterval = (quality) => {
    if (!currentFlashcard.value) return "";

    const ef = currentFlashcard.value.easiness_factor || 2.5;
    const reps = currentFlashcard.value.repetitions || 0;
    const currentInterval = currentFlashcard.value.interval_days || 1;

    // Po odpowiedzi repetitions zostanie zwiększone (dla hard/good)
    const nextReps = quality === "again" ? 0 : reps + 1;

    switch (quality) {
        case "again":
            // Reset - powtórz jutro
            return "Jutro";

        case "hard":
            // Krótszy interwał (60%)
            if (nextReps === 1) return "Za 1 dzień";
            if (nextReps === 2) return "Za 2 dni";
            const hardInterval = Math.max(
                1,
                Math.ceil(currentInterval * ef * 0.6),
            );
            return hardInterval === 1 ? "Jutro" : `Za ${hardInterval} dni`;

        case "good":
            // Normalny interwał
            if (nextReps === 1) return "Za 1 dzień";
            if (nextReps === 2) return "Za 3 dni";
            const goodInterval = Math.max(1, Math.ceil(currentInterval * ef));
            return `Za ${goodInterval} dni`;

        default:
            return "";
    }
};

const flipCard = () => {
    if (isAnimating.value) return;
    isFlipped.value = !isFlipped.value;
};

const answerFlashcard = async (quality) => {
    if (isAnimating.value || !isFlipped.value) return;

    isAnimating.value = true;
    sessionStats.value[quality]++;
    answeredCount.value++;

    const flashcardId = currentFlashcard.value.id;

    try {
        // Użyj fetch zamiast router.post dla lepszej kontroli nad odpowiedzią JSON
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";

        const response = await fetch(
            route("flashcards.review.submit", { flashcard: flashcardId }),
            {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "X-Requested-With": "XMLHttpRequest",
                },
                body: JSON.stringify({ quality }),
            },
        );

        if (response.ok) {
            const data = await response.json();

            // Zaktualizuj fiszkę w lokalnym stanie (dla synchronizacji)
            if (data.flashcard) {
                const index = props.flashcards.findIndex(
                    (f) => f.id === flashcardId,
                );
                if (index !== -1) {
                    // Aktualizuj dane fiszki - ważne dla synchronizacji między widokami
                    Object.assign(props.flashcards[index], data.flashcard);
                }
            }
        }
    } catch (error) {
        console.error("Failed to save review:", error);
    }

    setTimeout(() => {
        if (hasNext.value) {
            currentIndex.value++;
            isFlipped.value = false;
        }
        isAnimating.value = false;
    }, 300);
};

const handleKeyPress = (e) => {
    if (isAnimating.value) return;

    switch (e.key) {
        case " ":
        case "Enter":
            e.preventDefault();
            flipCard();
            break;
        case "1":
            if (isFlipped.value) answerFlashcard("again");
            break;
        case "2":
            if (isFlipped.value) answerFlashcard("hard");
            break;
        case "3":
            if (isFlipped.value) answerFlashcard("good");
            break;
    }
};

onMounted(() => {
    window.addEventListener("keydown", handleKeyPress);
});

onUnmounted(() => {
    window.removeEventListener("keydown", handleKeyPress);
});

const restartSession = () => {
    currentIndex.value = 0;
    answeredCount.value = 0;
    isFlipped.value = false;
    sessionStats.value = { again: 0, hard: 0, good: 0 };
};
</script>

<template>
    <div class="space-y-4 sm:space-y-6 px-2 sm:px-0">
        <!-- Empty State: Brak fiszek do nauki -->
        <div v-if="isEmpty" class="mx-auto max-w-2xl text-center py-8">
            <div
                class="rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-6 sm:p-8 space-y-6"
            >
                <div
                    class="mx-auto flex h-16 w-16 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-green-50 dark:bg-green-900/30"
                >
                    <Trophy
                        :size="32"
                        class="sm:w-10 sm:h-10 text-green-600 dark:text-green-400"
                    />
                </div>

                <div>
                    <h2
                        class="mb-2 text-xl sm:text-2xl font-semibold text-gray-900 dark:text-white"
                    >
                        Wszystko na dziś zrobione!
                    </h2>
                    <p
                        class="text-sm sm:text-base text-gray-600 dark:text-gray-400"
                    >
                        Nie masz żadnych fiszek do powtórki. Świetna robota!
                        Wróć jutro, aby kontynuować naukę.
                    </p>
                </div>

                <button
                    @click="onExit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl border-2 border-gray-300 dark:border-gray-600 px-6 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    <ArrowLeft :size="18" />
                    Wróć do listy
                </button>
            </div>
        </div>

        <!-- Normal Study Mode -->
        <template v-else>
            <!-- Header / Progress -->
            <div class="flex items-center justify-between">
                <button
                    @click="onExit"
                    class="inline-flex items-center text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors"
                >
                    <ArrowLeft :size="16" class="mr-1.5 sm:mr-2" />
                    <span class="hidden sm:inline">Zakończ naukę</span>
                    <span class="sm:hidden">Wróć</span>
                </button>

                <div class="text-right">
                    <p
                        class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 font-light"
                    >
                        Postęp
                    </p>
                    <p
                        class="text-xl sm:text-2xl font-light text-gray-900 dark:text-white tabular-nums"
                    >
                        {{ answeredCount }} / {{ flashcards.length }}
                    </p>
                </div>
            </div>

            <div
                class="h-1.5 sm:h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
            >
                <div
                    class="h-full bg-indigo-600 transition-all duration-300"
                    :style="{ width: `${progress}%` }"
                />
            </div>

            <!-- Completion State -->
            <div v-if="isCompleted" class="mx-auto max-w-2xl text-center">
                <div
                    class="rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 sm:p-8 space-y-4 sm:space-y-8"
                >
                    <div
                        class="mx-auto flex h-14 w-14 sm:h-20 sm:w-20 items-center justify-center rounded-full bg-green-50 dark:bg-green-900/30"
                    >
                        <Trophy
                            :size="28"
                            class="sm:w-10 sm:h-10 text-green-600 dark:text-green-400"
                        />
                    </div>

                    <div>
                        <h2
                            class="mb-1 sm:mb-2 text-xl sm:text-3xl font-semibold text-gray-900 dark:text-white"
                        >
                            Świetna robota!
                        </h2>
                        <p
                            class="text-sm sm:text-base text-gray-600 dark:text-gray-400 font-light"
                        >
                            Ukończyłeś sesję {{ flashcards.length }} fiszek
                        </p>
                    </div>

                    <div class="grid gap-2 sm:gap-4 grid-cols-3">
                        <div
                            class="rounded-xl sm:rounded-2xl border-2 border-green-200 dark:border-green-800 bg-green-50 dark:bg-green-900/30 p-3 sm:p-6"
                        >
                            <div
                                class="mb-1 sm:mb-2 flex items-center justify-center gap-1 sm:gap-2 text-green-700 dark:text-green-400"
                            >
                                <Check :size="16" class="sm:w-5 sm:h-5" />
                                <span class="text-xs sm:text-base font-medium"
                                    >Umiem</span
                                >
                            </div>
                            <p
                                class="text-xl sm:text-3xl font-light text-green-600 dark:text-green-400 tabular-nums"
                            >
                                {{ sessionStats.good }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl sm:rounded-2xl border-2 border-yellow-200 dark:border-yellow-800 bg-yellow-50 dark:bg-yellow-900/30 p-3 sm:p-6"
                        >
                            <div
                                class="mb-1 sm:mb-2 flex items-center justify-center gap-1 sm:gap-2 text-yellow-700 dark:text-yellow-400"
                            >
                                <Minus :size="16" class="sm:w-5 sm:h-5" />
                                <span class="text-xs sm:text-base font-medium"
                                    >Średnio</span
                                >
                            </div>
                            <p
                                class="text-xl sm:text-3xl font-light text-yellow-600 dark:text-yellow-400 tabular-nums"
                            >
                                {{ sessionStats.hard }}
                            </p>
                        </div>

                        <div
                            class="rounded-xl sm:rounded-2xl border-2 border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 p-3 sm:p-6"
                        >
                            <div
                                class="mb-1 sm:mb-2 flex items-center justify-center gap-1 sm:gap-2 text-red-700 dark:text-red-400"
                            >
                                <X :size="16" class="sm:w-5 sm:h-5" />
                                <span class="text-xs sm:text-base font-medium"
                                    >Nie umiem</span
                                >
                            </div>
                            <p
                                class="text-xl sm:text-3xl font-light text-red-600 dark:text-red-400 tabular-nums"
                            >
                                {{ sessionStats.again }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <p
                            class="mb-1.5 sm:mb-2 text-xs sm:text-sm font-medium text-gray-600 dark:text-gray-400"
                        >
                            Skuteczność
                        </p>
                        <div
                            class="h-2 sm:h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
                        >
                            <div
                                class="h-full bg-green-500 transition-all"
                                :style="{
                                    width: `${((sessionStats.good + sessionStats.hard) / flashcards.length) * 100}%`,
                                }"
                            />
                        </div>
                        <p
                            class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-light text-gray-900 dark:text-white tabular-nums"
                        >
                            {{
                                Math.round(
                                    ((sessionStats.good + sessionStats.hard) /
                                        flashcards.length) *
                                        100,
                                )
                            }}%
                        </p>
                    </div>

                    <div class="flex gap-2 sm:gap-4">
                        <button
                            @click="onExit"
                            class="flex-1 rounded-lg sm:rounded-xl border-2 border-gray-300 dark:border-gray-600 px-4 py-2.5 sm:px-6 sm:py-3 text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                        >
                            Wróć
                        </button>
                        <button
                            @click="restartSession"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 sm:gap-2 rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2.5 sm:px-6 sm:py-3 text-xs sm:text-sm font-semibold text-white hover:bg-indigo-700 transition-colors"
                        >
                            <RotateCcw
                                :size="16"
                                class="sm:w-[18px] sm:h-[18px]"
                            />
                            Powtórz
                        </button>
                    </div>
                </div>
            </div>

            <!-- Card View -->
            <div v-else-if="currentFlashcard" class="mx-auto max-w-3xl">
                <div class="perspective-1000 relative h-[320px] sm:h-[450px]">
                    <div
                        :class="[
                            'preserve-3d relative h-full w-full cursor-pointer transition-all duration-700',
                            isFlipped ? 'rotate-y-180' : '',
                        ]"
                        @click="flipCard"
                    >
                        <!-- Front -->
                        <div
                            class="backface-hidden absolute inset-0 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 sm:p-8 flex flex-col items-center justify-center"
                        >
                            <span
                                class="mb-3 sm:mb-6 inline-flex items-center rounded-lg sm:rounded-xl bg-gray-100 dark:bg-gray-700 px-3 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300"
                            >
                                {{ currentFlashcard.category || "Ogólne" }}
                            </span>

                            <h2
                                class="mb-4 sm:mb-8 text-center text-lg sm:text-2xl md:text-3xl font-semibold text-gray-900 dark:text-white px-2 sm:px-4 select-none leading-tight"
                            >
                                {{ currentFlashcard.question }}
                            </h2>

                            <div
                                class="rounded-lg sm:rounded-xl bg-gray-50 dark:bg-gray-700/50 px-4 py-2.5 sm:px-6 sm:py-4"
                            >
                                <p
                                    class="text-center text-xs sm:text-sm text-gray-600 dark:text-gray-400"
                                >
                                    Dotknij aby obrócić
                                </p>
                            </div>

                            <div
                                class="absolute bottom-3 sm:bottom-6 left-3 sm:left-6 right-3 sm:right-6 flex items-center justify-between text-[10px] sm:text-sm text-gray-500 dark:text-gray-400"
                            >
                                <div class="flex items-center gap-1 sm:gap-2">
                                    <Brain :size="14" class="sm:w-4 sm:h-4" />
                                    <span class="font-light"
                                        >#{{
                                            (currentFlashcard.repetitions ||
                                                0) + 1
                                        }}</span
                                    >
                                </div>
                                <div class="flex items-center gap-1 sm:gap-2">
                                    <Calendar
                                        :size="14"
                                        class="sm:w-4 sm:h-4"
                                    />
                                    <span class="font-light"
                                        >{{
                                            currentFlashcard.interval_days || 0
                                        }}d</span
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Back -->
                        <div
                            class="backface-hidden rotate-y-180 absolute inset-0 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 sm:p-8 flex flex-col"
                        >
                            <div
                                class="flex flex-1 items-center justify-center"
                            >
                                <div class="text-center px-2 sm:px-4">
                                    <p
                                        class="mb-2 sm:mb-4 text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >
                                        Odpowiedź
                                    </p>
                                    <p
                                        class="text-base sm:text-xl md:text-2xl leading-relaxed text-gray-900 dark:text-white select-none"
                                    >
                                        {{ currentFlashcard.answer }}
                                    </p>
                                </div>
                            </div>

                            <div
                                class="mt-auto rounded-xl sm:rounded-2xl bg-gray-50 dark:bg-gray-700/50 p-3 sm:p-6"
                            >
                                <p
                                    class="text-center text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 sm:mb-5"
                                >
                                    Jak dobrze znasz tę odpowiedź?
                                </p>

                                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                                    <button
                                        @click.stop="answerFlashcard('again')"
                                        :disabled="isAnimating"
                                        class="flex flex-col items-center gap-1.5 sm:gap-3 rounded-xl sm:rounded-2xl border-2 border-red-200 dark:border-red-800 bg-white dark:bg-gray-800 p-2.5 sm:p-5 transition-all hover:border-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 hover:shadow-md disabled:opacity-50"
                                    >
                                        <div
                                            class="w-8 h-8 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-red-100 dark:bg-red-900/50 flex items-center justify-center"
                                        >
                                            <X
                                                :size="18"
                                                class="sm:w-6 sm:h-6 text-red-600 dark:text-red-400"
                                            />
                                        </div>
                                        <div class="text-center">
                                            <span
                                                class="block text-[10px] sm:text-sm font-semibold text-red-700 dark:text-red-400"
                                                >Nie umiem</span
                                            >
                                            <span
                                                class="hidden sm:block text-xs text-red-500 dark:text-red-400 font-light mt-1"
                                                >{{
                                                    getNextInterval("again")
                                                }}</span
                                            >
                                        </div>
                                    </button>

                                    <button
                                        @click.stop="answerFlashcard('hard')"
                                        :disabled="isAnimating"
                                        class="flex flex-col items-center gap-1.5 sm:gap-3 rounded-xl sm:rounded-2xl border-2 border-yellow-200 dark:border-yellow-800 bg-white dark:bg-gray-800 p-2.5 sm:p-5 transition-all hover:border-yellow-400 hover:bg-yellow-50 dark:hover:bg-yellow-900/30 hover:shadow-md disabled:opacity-50"
                                    >
                                        <div
                                            class="w-8 h-8 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-yellow-100 dark:bg-yellow-900/50 flex items-center justify-center"
                                        >
                                            <Minus
                                                :size="18"
                                                class="sm:w-6 sm:h-6 text-yellow-600 dark:text-yellow-400"
                                            />
                                        </div>
                                        <div class="text-center">
                                            <span
                                                class="block text-[10px] sm:text-sm font-semibold text-yellow-700 dark:text-yellow-400"
                                                >Średnio</span
                                            >
                                            <span
                                                class="hidden sm:block text-xs text-yellow-600 dark:text-yellow-400 font-light mt-1"
                                                >{{
                                                    getNextInterval("hard")
                                                }}</span
                                            >
                                        </div>
                                    </button>

                                    <button
                                        @click.stop="answerFlashcard('good')"
                                        :disabled="isAnimating"
                                        class="flex flex-col items-center gap-1.5 sm:gap-3 rounded-xl sm:rounded-2xl border-2 border-green-200 dark:border-green-800 bg-white dark:bg-gray-800 p-2.5 sm:p-5 transition-all hover:border-green-400 hover:bg-green-50 dark:hover:bg-green-900/30 hover:shadow-md disabled:opacity-50"
                                    >
                                        <div
                                            class="w-8 h-8 sm:w-12 sm:h-12 rounded-lg sm:rounded-xl bg-green-100 dark:bg-green-900/50 flex items-center justify-center"
                                        >
                                            <Check
                                                :size="18"
                                                class="sm:w-6 sm:h-6 text-green-600 dark:text-green-400"
                                            />
                                        </div>
                                        <div class="text-center">
                                            <span
                                                class="block text-[10px] sm:text-sm font-semibold text-green-700 dark:text-green-400"
                                                >Umiem</span
                                            >
                                            <span
                                                class="hidden sm:block text-xs text-green-600 dark:text-green-400 font-light mt-1"
                                                >{{
                                                    getNextInterval("good")
                                                }}</span
                                            >
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4 sm:mt-6 text-center">
                    <p
                        class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 font-light"
                    >
                        Fiszka
                        <span
                            class="font-semibold text-indigo-600 dark:text-indigo-400"
                            >{{ currentIndex + 1 }}</span
                        >
                        z
                        <span
                            class="font-semibold text-gray-900 dark:text-white"
                            >{{ flashcards.length }}</span
                        >
                    </p>
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
.perspective-1000 {
    perspective: 1000px;
}

.preserve-3d {
    transform-style: preserve-3d;
}

.backface-hidden {
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
}

.rotate-y-180 {
    transform: rotateY(180deg);
}
</style>
