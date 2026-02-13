<script setup>
import { Head } from "@inertiajs/vue3";
import { onMounted, onUnmounted } from "vue";
import LandingNavbar from "@/Components/Landing/LandingNavbar.vue";
import LandingHero from "@/Components/Landing/LandingHero.vue";
import HowItWorks from "@/Components/Landing/HowItWorks.vue";
import LandingFeatures from "@/Components/Landing/LandingFeatures.vue";
import Testimonials from "@/Components/Landing/Testimonials.vue";
import FAQ from "@/Components/Landing/FAQ.vue";
import LandingCTA from "@/Components/Landing/LandingCTA.vue";
import LandingFooter from "@/Components/Landing/LandingFooter.vue";

// Wymuś tryb jasny na landing page
let wasDark = false;
onMounted(() => {
    wasDark = document.documentElement.classList.contains("dark");
    document.documentElement.classList.remove("dark");
});
onUnmounted(() => {
    if (wasDark) {
        document.documentElement.classList.add("dark");
    }
});

defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    laravelVersion: {
        type: String,
        required: false,
    },
    phpVersion: {
        type: String,
        required: false,
    },
});
</script>

<template>
    <Head title="Zakui - Ucz się mądrzej, nie ciężej" />

    <div
        class="bg-[#f6f6f8] text-slate-900 antialiased overflow-x-hidden min-h-screen"
    >
        <LandingNavbar
            :can-login="canLogin"
            :can-register="canRegister"
            :authenticated="$page.props.auth?.user"
        />

        <main
            class="relative pt-16 flex flex-col"
            style="min-height: calc(100vh - 64px)"
        >
            <LandingHero :authenticated="$page.props.auth?.user" />
            <HowItWorks />
            <LandingFeatures />
            <Testimonials />
            <FAQ />
            <LandingCTA :authenticated="$page.props.auth?.user" />
            <LandingFooter />
        </main>
    </div>
</template>

<style>
@import url("https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700;800;900&display=swap");
</style>
