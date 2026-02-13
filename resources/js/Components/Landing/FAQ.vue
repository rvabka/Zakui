<script setup>
import { ChevronDown } from "lucide-vue-next";
import { ref, onMounted, onUnmounted } from "vue";

const faqs = [
    {
        question: "Czy Zakui jest darmowe?",
        answer: "Tak, podstawowa wersja Zakui jest darmowa i pozwala na tworzenie ograniczonej liczby zestawów fiszek miesięcznie. Plan Pro oferuje nielimitowany dostęp.",
    },
    {
        question: "Jakie formaty plików są obsługiwane?",
        answer: "Możesz przesyłać zdjęcia notatek (JPG, PNG) oraz dokumenty PDF. Nasze AI poradzi sobie zarówno z tekstem drukowanym, jak i pismem ręcznym.",
    },
    {
        question: "Czy mogę edytować wygenerowane fiszki?",
        answer: "Oczywiście! Każdy element wygenerowany przez AI jest w pełni edytowalny. Możesz dodawać własne notatki, zmieniać treść lub usuwać karty.",
    },
];

const openIndex = ref(null);
const sectionRef = ref(null);
const isVisible = ref(false);

const toggle = (index) => {
    openIndex.value = openIndex.value === index ? null : index;
};

onMounted(() => {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    isVisible.value = true;
                }
            });
        },
        { threshold: 0.2 },
    );

    if (sectionRef.value) {
        observer.observe(sectionRef.value);
    }

    onUnmounted(() => observer.disconnect());
});
</script>

<template>
    <section
        ref="sectionRef"
        class="py-20 bg-[#f6f6f8] border-t border-slate-200 overflow-hidden"
    >
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="text-center mb-12"
                :class="{ 'animate-fade-in-up': isVisible }"
            >
                <h2 class="text-3xl font-bold text-slate-900">
                    Częste pytania
                </h2>
            </div>

            <div class="space-y-4">
                <div
                    v-for="(faq, index) in faqs"
                    :key="index"
                    class="bg-white rounded-xl border border-slate-200 overflow-hidden transition-all duration-300 hover:shadow-md faq-item"
                    :class="[
                        { 'animate-fade-in-up': isVisible },
                        {
                            'border-[#4238CA]/30 shadow-md':
                                openIndex === index,
                        },
                    ]"
                    :style="{ animationDelay: `${0.1 + index * 0.1}s` }"
                >
                    <button
                        @click="toggle(index)"
                        class="flex justify-between items-center cursor-pointer p-6 w-full text-left group"
                    >
                        <h3
                            class="font-bold text-slate-900 pr-4 group-hover:text-[#4238CA] transition-colors"
                        >
                            {{ faq.question }}
                        </h3>
                        <div
                            class="w-8 h-8 rounded-full flex items-center justify-center transition-all duration-300 flex-shrink-0"
                            :class="
                                openIndex === index
                                    ? 'bg-[#4238CA] rotate-180'
                                    : 'bg-slate-100 group-hover:bg-[#4238CA]/10'
                            "
                        >
                            <ChevronDown
                                :size="18"
                                class="transition-colors duration-300"
                                :class="
                                    openIndex === index
                                        ? 'text-white'
                                        : 'text-slate-400 group-hover:text-[#4238CA]'
                                "
                            />
                        </div>
                    </button>
                    <Transition
                        enter-active-class="transition-all duration-300 ease-out"
                        enter-from-class="opacity-0 max-h-0"
                        enter-to-class="opacity-100 max-h-48"
                        leave-active-class="transition-all duration-200 ease-in"
                        leave-from-class="opacity-100 max-h-48"
                        leave-to-class="opacity-0 max-h-0"
                    >
                        <div
                            v-show="openIndex === index"
                            class="overflow-hidden"
                        >
                            <div
                                class="px-6 pb-6 text-slate-600 border-t border-slate-100 pt-4"
                            >
                                {{ faq.answer }}
                            </div>
                        </div>
                    </Transition>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.animate-fade-in-up {
    animation: fade-in-up 0.8s ease-out forwards;
    opacity: 0;
}

@keyframes fade-in-up {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.faq-item {
    position: relative;
}

.faq-item::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 0;
    background: #4238ca;
    transition: width 0.3s ease;
    border-radius: 12px 0 0 12px;
}

.faq-item:hover::before {
    width: 4px;
}
</style>
