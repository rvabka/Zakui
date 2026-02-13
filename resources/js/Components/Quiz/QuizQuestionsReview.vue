<script setup>
import { ref } from "vue";
import { Check, X, ChevronDown, ChevronUp } from "lucide-vue-next";

defineProps({
    questions: {
        type: Array,
        required: true,
    },
    userAnswers: {
        type: Object,
        default: () => ({}),
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const expandedQuestions = ref({});

const toggleQuestion = (questionId) => {
    expandedQuestions.value[questionId] = !expandedQuestions.value[questionId];
};
</script>

<template>
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 overflow-hidden"
    >
        <div
            :class="[
                'border-b border-gray-100 dark:border-gray-700',
                compact ? 'px-4 py-3' : 'px-5 py-4',
            ]"
        >
            <h3 class="font-semibold text-gray-900 dark:text-white">
                Przegląd pytań
            </h3>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            <div v-for="(question, index) in questions" :key="question.id">
                <button
                    @click="toggleQuestion(question.id)"
                    :class="[
                        'w-full flex items-center justify-between text-left text-wrap max-w-full hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors',
                        compact ? 'p-3' : 'p-4',
                    ]"
                >
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <div
                            :class="[
                                'flex-shrink-0 rounded-lg flex items-center justify-center',
                                compact ? 'w-7 h-7' : 'w-8 h-8',
                                userAnswers?.[question.id] ===
                                question.correct_answer
                                    ? 'bg-green-50 dark:bg-green-900/30 text-green-600 dark:text-green-400'
                                    : 'bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400',
                            ]"
                        >
                            <Check
                                v-if="
                                    userAnswers?.[question.id] ===
                                    question.correct_answer
                                "
                                :size="compact ? 14 : 16"
                            />
                            <X v-else :size="compact ? 14 : 16" />
                        </div>
                        <span
                            :class="[
                                'font-medium text-gray-900 dark:text-white line-clamp-2 break-words',
                                compact ? 'text-xs' : 'text-sm',
                            ]"
                        >
                            {{ index + 1 }}. {{ question.question }}
                        </span>
                    </div>
                    <component
                        :is="
                            expandedQuestions[question.id]
                                ? ChevronUp
                                : ChevronDown
                        "
                        :size="18"
                        class="text-gray-400 dark:text-gray-500 flex-shrink-0"
                    />
                </button>

                <div
                    v-if="expandedQuestions[question.id]"
                    :class="[
                        'bg-gray-50 dark:bg-gray-900/50',
                        compact ? 'px-3 pb-3' : 'px-4 pb-4',
                    ]"
                >
                    <!-- Full question text when expanded -->
                    <p
                        :class="[
                            'font-medium text-gray-900 dark:text-white mb-3 break-words',
                            compact ? 'text-xs' : 'text-sm',
                        ]"
                    >
                        {{ index + 1 }}. {{ question.question }}
                    </p>
                    <div class="space-y-2">
                        <div
                            v-for="(option, optIndex) in question.options"
                            :key="optIndex"
                            :class="[
                                'flex items-center gap-3 rounded-lg text-sm',
                                compact ? 'p-2' : 'p-3',
                                optIndex === question.correct_answer
                                    ? 'bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800'
                                    : userAnswers?.[question.id] === optIndex
                                      ? 'bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800'
                                      : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700',
                            ]"
                        >
                            <div
                                :class="[
                                    'flex-shrink-0 rounded text-xs font-semibold flex items-center justify-center',
                                    compact ? 'w-5 h-5' : 'w-6 h-6',
                                    optIndex === question.correct_answer
                                        ? 'bg-green-600 text-white'
                                        : userAnswers?.[question.id] ===
                                            optIndex
                                          ? 'bg-red-600 text-white'
                                          : 'bg-gray-200 dark:bg-gray-600 text-gray-600 dark:text-gray-300',
                                ]"
                            >
                                {{ ["A", "B", "C", "D"][optIndex] }}
                            </div>
                            <span
                                class="text-gray-900 dark:text-white flex-1"
                                >{{ option }}</span
                            >
                            <Check
                                v-if="optIndex === question.correct_answer"
                                :size="16"
                                class="text-green-600 dark:text-green-400"
                            />
                            <X
                                v-else-if="
                                    userAnswers?.[question.id] === optIndex
                                "
                                :size="16"
                                class="text-red-600 dark:text-red-400"
                            />
                        </div>
                    </div>

                    <div
                        v-if="question.explanation"
                        class="mt-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 p-3"
                    >
                        <p
                            class="text-xs font-medium text-indigo-700 dark:text-indigo-400 mb-1"
                        >
                            Wyjaśnienie
                        </p>
                        <p
                            class="text-sm text-indigo-800 dark:text-indigo-300 font-light"
                        >
                            {{ question.explanation }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
