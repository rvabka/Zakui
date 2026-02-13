<script setup>
import AuthLayout from "@/Components/AuthLayout.vue";
import Button from "@/Components/Button.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: "",
});

const submit = () => {
    form.post(route("password.email"));
};
</script>

<template>
    <AuthLayout title="Resetuj hasło">
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border-2 border-[#DDDFDE] dark:border-gray-700"
        >
            <div class="text-center mb-8">
                <h1
                    class="text-3xl font-semibold text-gray-900 dark:text-white mb-2"
                >
                    Zapomniałeś hasła?
                </h1>
                <p class="text-gray-600 dark:text-gray-400">
                    Podaj swój adres email, a wyślemy Ci link do resetowania
                    hasła
                </p>
            </div>

            <div
                v-if="status"
                class="mb-4 text-sm font-medium text-green-600 dark:text-green-400"
            >
                {{ status }}
            </div>

            <form @submit.prevent="submit" class="space-y-6">
                <div>
                    <InputLabel for="email" value="Adres email" />
                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        v-model="form.email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="twoj@email.com"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <Button
                    variant="primary"
                    class="w-full justify-center"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Wyślij link resetujący
                </Button>
            </form>
        </div>
    </AuthLayout>
</template>
