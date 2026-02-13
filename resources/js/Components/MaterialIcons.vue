<script setup>
import { FileText, Brain, Zap, Loader, Mic } from "lucide-vue-next";

const props = defineProps({
    materials: {
        type: Object,
        default: () => ({ summaries: 0, flashcards: 0, quizzes: 0 }),
    },
    showPending: {
        type: Boolean,
        default: false,
    },
    // ✅ New flags from backend to fix infinite spinner
    hasRequestedSummary: { type: Boolean, default: false },
    hasRequestedFlashcards: { type: Boolean, default: false },
    hasRequestedQuiz: { type: Boolean, default: false },
    hasRequestedPodcast: { type: Boolean, default: false },
    summaryReady: { type: Boolean, default: false },
    flashcardsReady: { type: Boolean, default: false },
    quizReady: { type: Boolean, default: false },
    podcastStatus: { type: String, default: "none" }, // 'none', 'processing', 'ready', 'failed'
});
</script>

<template>
    <div class="flex items-center -space-x-2">
        <!-- Streszczenie -->
        <div
            v-if="materials?.summaries > 0 || summaryReady"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-blue-50 dark:bg-blue-900/30 hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors cursor-help border-2 border-white dark:border-gray-800"
        >
            <FileText :size="18" class="text-blue-600 dark:text-blue-400" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    {{
                        materials?.summaries === 1
                            ? "1 Streszczenie"
                            : `${materials?.summaries || 1} Streszczenia`
                    }}
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Streszczenie w kolejce (only if requested AND not ready) -->
        <div
            v-else-if="showPending && hasRequestedSummary && !summaryReady"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 border-2 border-white dark:border-gray-800"
        >
            <Loader :size="16" class="text-blue-400 animate-spin" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    Streszczenie w kolejce...
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fiszki -->
        <div
            v-if="materials?.flashcards > 0 || flashcardsReady"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-purple-50 dark:bg-purple-900/30 hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors cursor-help border-2 border-white dark:border-gray-800"
        >
            <Brain :size="18" class="text-purple-600 dark:text-purple-400" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    {{
                        materials?.flashcards === 1
                            ? "1 Fiszka"
                            : `${materials?.flashcards || 0} Fiszek`
                    }}
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Fiszki w kolejce (only if requested AND not ready) -->
        <div
            v-else-if="
                showPending && hasRequestedFlashcards && !flashcardsReady
            "
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 border-2 border-white dark:border-gray-800"
        >
            <Loader :size="16" class="text-purple-400 animate-spin" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    Fiszki w kolejce...
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz -->
        <div
            v-if="materials?.quizzes > 0 || quizReady"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-orange-50 dark:bg-orange-900/30 hover:bg-orange-100 dark:hover:bg-orange-900/50 transition-colors cursor-help border-2 border-white dark:border-gray-800"
        >
            <Zap :size="18" class="text-orange-600 dark:text-orange-400" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    {{
                        materials?.quizzes === 1
                            ? "1 Quiz"
                            : `${materials?.quizzes || 0} Quizów`
                    }}
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Quiz w kolejce (only if requested AND not ready) -->
        <div
            v-else-if="showPending && hasRequestedQuiz && !quizReady"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 border-2 border-white dark:border-gray-800"
        >
            <Loader :size="16" class="text-orange-400 animate-spin" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    Quiz w kolejce...
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Podcast Ready -->
        <div
            v-if="podcastStatus === 'ready'"
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-900/30 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors cursor-help border-2 border-white dark:border-gray-800"
        >
            <Mic :size="18" class="text-emerald-600 dark:text-emerald-400" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    Podcast gotowy
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Podcast w kolejce (only if requested AND processing) -->
        <div
            v-else-if="
                showPending &&
                hasRequestedPodcast &&
                podcastStatus === 'processing'
            "
            class="group/tooltip relative flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 dark:bg-gray-700 border-2 border-white dark:border-gray-800"
        >
            <Loader :size="16" class="text-emerald-400 animate-spin" />
            <div
                class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 hidden group-hover/tooltip:block z-10"
            >
                <div
                    class="bg-gray-900 dark:bg-gray-700 text-white text-xs rounded-lg py-1.5 px-3 whitespace-nowrap"
                >
                    Podcast w kolejce...
                    <div
                        class="absolute top-full left-1/2 -translate-x-1/2 -mt-px"
                    >
                        <div
                            class="border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"
                        ></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Brak materiałów -->
        <span
            v-if="
                !materials?.summaries &&
                !materials?.flashcards &&
                !materials?.quizzes &&
                podcastStatus === 'none' &&
                !showPending
            "
            class="text-xs text-gray-400 dark:text-gray-500 font-light pl-2"
        >
            Brak materiałów
        </span>
    </div>
</template>
