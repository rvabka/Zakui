<script setup>
import { CloudUpload, Sparkles, GraduationCap } from "lucide-vue-next";
import { onMounted, onUnmounted, ref } from "vue";

const sectionRef = ref(null);
const isVisible = ref(false);

const steps = [
    {
        icon: CloudUpload,
        title: "1. Wrzuć materiały",
        description:
            "Zrób zdjęcie notatek, zeskanuj książkę lub prześlij plik PDF z wykładami.",
    },
    {
        icon: Sparkles,
        title: "2. Magia AI",
        description:
            "Zakui analizuje treść i w kilka sekund tworzy fiszki, podsumowania i quizy.",
    },
    {
        icon: GraduationCap,
        title: "3. Ucz się skutecznie",
        description:
            "Korzystaj z gotowych materiałów w dowolnym miejscu i czasie.",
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
                class="text-center mb-16"
                :class="{ 'animate-fade-in-up': isVisible }"
            >
                <span
                    class="text-[#4238CA] font-bold tracking-wider uppercase text-sm"
                    >Jak to działa</span
                >
                <h2 class="mt-2 text-3xl font-bold text-slate-900 sm:text-4xl">
                    Trzy kroki do lepszych ocen
                </h2>
            </div>

            <div class="grid md:grid-cols-3 gap-12 relative">
                <!-- Connecting line -->
                <div
                    class="hidden md:block absolute top-12 left-[16.67%] right-[16.67%] h-0.5 bg-slate-100 z-0"
                >
                    <div
                        class="h-full bg-[#4238CA] transition-all duration-1000 ease-out"
                        :style="{ width: isVisible ? '100%' : '0%' }"
                    ></div>
                </div>

                <div
                    v-for="(step, index) in steps"
                    :key="step.title"
                    class="relative z-10 flex flex-col items-center text-center"
                    :class="{ 'animate-fade-in-up': isVisible }"
                    :style="{ animationDelay: `${0.2 + index * 0.2}s` }"
                >
                    <div
                        class="w-24 h-24 bg-white border-4 border-[#4238CA]/10 rounded-full flex items-center justify-center mb-6 shadow-sm transition-all duration-500 hover:scale-110 hover:shadow-lg hover:border-[#4238CA]/30 group"
                    >
                        <component
                            :is="step.icon"
                            :size="40"
                            class="text-[#4238CA] transition-transform duration-300 group-hover:scale-110"
                        />
                    </div>
                    <h3 class="text-xl font-bold text-slate-900 mb-3">
                        {{ step.title }}
                    </h3>
                    <p class="text-slate-600">{{ step.description }}</p>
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
</style>
