<script setup>
import AuthLayout from "@/Components/AuthLayout.vue";
import Button from "@/Components/Button.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route("verification.send"));
};

const verificationLinkSent = computed(
    () => props.status === "verification-link-sent",
);
</script>

<template>
    <AuthLayout title="Weryfikacja email">
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border-2 border-[#DDDFDE] dark:border-gray-700"
        >
            <div class="text-center mb-8">
                <h1
                    class="text-3xl font-semibold text-gray-900 dark:text-white mb-2"
                >
                    Zweryfikuj swój email
                </h1>
                <p class="text-gray-600 dark:text-gray-400 mb-4">
                    Dziękujemy za rejestrację! Zanim zaczniesz, zweryfikuj swój
                    adres email klikając w link, który właśnie do Ciebie
                    wysłaliśmy.
                </p>
            </div>

            <div
                v-if="verificationLinkSent"
                class="mb-4 text-sm font-medium text-green-600 dark:text-green-400 text-center"
            >
                Nowy link weryfikacyjny został wysłany na Twój adres email.
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <Button
                    variant="primary"
                    class="w-full justify-center"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Wyślij ponownie email weryfikacyjny
                </Button>

                <div class="text-center">
                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 hover:underline"
                    >
                        Wyloguj się
                    </Link>
                </div>
            </form>
        </div>
    </AuthLayout>
</template>
