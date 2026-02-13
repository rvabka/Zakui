<script setup>
import { Star } from "lucide-vue-next";
import { onMounted, onUnmounted, ref } from "vue";

const sectionRef = ref(null);
const isVisible = ref(false);

const testimonials = [
    {
        quote: "Zakui uratowało moją sesję. Zamiast pisać notatki przez tydzień, miałem gotowe fiszki w 5 minut. Rewelacja!",
        author: "Julia K.",
        role: "Studentka Medycyny",
        initials: "JK",
        color: "bg-[#4238CA]/20 text-[#4238CA]",
    },
    {
        quote: "Dzięki Spaced Repetition wreszcie pamiętam słówka z angielskiego. Aplikacja jest super prosta w obsłudze.",
        author: "Tomek M.",
        role: "Uczeń Liceum",
        initials: "TM",
        color: "bg-emerald-100 text-emerald-700",
    },
    {
        quote: "Niesamowite jak dobrze AI radzi sobie z pismem odręcznym moich wykładowców. Oszczędność czasu nie do opisania.",
        author: "Anna D.",
        role: "Studentka Prawa",
        initials: "AD",
        color: "bg-amber-100 text-amber-700",
    },
];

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
    <section ref="sectionRef" class="py-20 bg-white overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="text-center mb-12"
                :class="{ 'animate-fade-in-up': isVisible }"
            >
                <h2 class="text-3xl font-bold text-slate-900">
                    Co mówią użytkownicy?
                </h2>
            </div>

            <div
                class="flex overflow-x-auto pb-8 gap-6 snap-x snap-mandatory scrollbar-hide"
            >
                <div
                    v-for="(testimonial, index) in testimonials"
                    :key="testimonial.author"
                    class="flex-shrink-0 w-80 snap-center bg-[#f6f6f8] p-6 rounded-2xl border border-slate-100 hover:border-[#4238CA]/30 transition-all duration-300 hover:shadow-lg hover:-translate-y-1 testimonial-card"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    :style="{ animationDelay: `${0.2 + index * 0.15}s` }"
                >
                    <!-- Stars -->
                    <div class="flex items-center gap-1 mb-4">
                        <Star
                            v-for="i in 5"
                            :key="i"
                            :size="16"
                            class="text-amber-400 star-animate"
                            :style="{ animationDelay: `${0.5 + i * 0.1}s` }"
                            fill="currentColor"
                        />
                    </div>

                    <!-- Quote -->
                    <p class="text-slate-700 mb-6 italic leading-relaxed">
                        "{{ testimonial.quote }}"
                    </p>

                    <!-- Author -->
                    <div class="flex items-center gap-3">
                        <div
                            :class="[
                                'w-10 h-10 rounded-full flex items-center justify-center font-bold transition-transform duration-300 hover:scale-110',
                                testimonial.color,
                            ]"
                        >
                            {{ testimonial.initials }}
                        </div>
                        <div>
                            <p class="font-bold text-slate-900 text-sm">
                                {{ testimonial.author }}
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ testimonial.role }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}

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

.star-animate {
    animation: star-pop 0.4s ease-out forwards;
    opacity: 0;
    transform: scale(0);
}

@keyframes star-pop {
    0% {
        opacity: 0;
        transform: scale(0) rotate(-180deg);
    }
    70% {
        transform: scale(1.2) rotate(10deg);
    }
    100% {
        opacity: 1;
        transform: scale(1) rotate(0deg);
    }
}

.testimonial-card {
    position: relative;
}

.testimonial-card::after {
    content: '"';
    position: absolute;
    top: 10px;
    right: 20px;
    font-size: 80px;
    font-family: Georgia, serif;
    color: rgba(66, 56, 202, 0.08);
    line-height: 1;
    pointer-events: none;
}
</style>
